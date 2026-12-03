<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    private function baseScopedQuery()
    {
        $user = Auth::user();
        $query = Complaint::query();

        if ($user->role === 'requester') {
            $query->where('created_by', $user->id);
        } elseif ($user->role !== 'super_admin') {
            $query->where('assigned_to', $user->id);
        }

        return $query;
    }

    private function ensureCanAccessComplaint(Complaint $complaint): void
    {
        $user = Auth::user();
        $canAccess = $user->role === 'super_admin'
            || ($user->role === 'requester'
                ? (int) $complaint->created_by === (int) $user->id
                : (int) $complaint->assigned_to === (int) $user->id);

        abort_unless($canAccess, 404);
    }

    private function logAudit(?int $complaintId, string $action, ?string $details = null): void
    {
        AuditLog::create([
            'complaint_id' => $complaintId,
            'user_id'      => Auth::id(),
            'action'       => $action,
            'details'      => $details,
        ]);
    }

    // 1. Liste des réclamations avec filtres
    public function index(Request $request)
    {
        $query = $this->baseScopedQuery()->with(['client', 'assignee']);
        $filters = $this->applyFilters($query, $request);
        $complaints = $query->latest()->limit(200)->get();

        return view('complaints.index', compact('complaints', 'filters'));
    }

    // 2. Formulaire nouvelle réclamation
    public function create()
    {
        $agents = Auth::user()->role === 'super_admin'
            ? User::where('role', 'agent')->where('is_active', 1)->orderBy('name')->get()
            : collect();

        return view('complaints.create', compact('agents'));
    }

    // 3. Enregistrement d'une nouvelle réclamation (Transaction + Compteur annuel JOK-YYYY-XXX)
    public function store(Request $request)
    {
        $user = Auth::user();
        $canSetPriority = $user->role !== 'requester';
        $data = $request->validate([
            'client_name'  => 'required|string|max:160',
            'client_phone' => 'required|string|max:40',
            'organization' => 'nullable|string|max:160',
            'client_email' => 'nullable|email|max:190',
            'title'        => 'required|string|max:180',
            'category'     => 'required|in:Technique,Facturation,Qualité de service,Livraison,Autre',
            'priority'     => $canSetPriority ? 'required|in:Basse,Moyenne,Haute,Critique' : 'prohibited',
            'description'  => 'required|string|max:10000',
            'assigned_to'  => $user->role === 'super_admin'
                ? [
                    'nullable',
                    'integer',
                    Rule::exists('jr_users', 'id')->where(function ($query) {
                        $query->where('role', 'agent')->where('is_active', 1);
                    }),
                ]
                : 'prohibited',
        ]);

        $phone = preg_replace('/\s+/', ' ', trim($data['client_phone']));
        $assignedTo = $user->role === 'super_admin'
            ? (!empty($data['assigned_to']) ? (int) $data['assigned_to'] : null)
            : ($user->role === 'agent' ? Auth::id() : null);
        $priority = $canSetPriority ? $data['priority'] : 'Moyenne';

        $complaint = DB::transaction(function () use ($data, $phone, $assignedTo, $priority) {
            $client = Client::updateOrCreate(
                ['phone' => $phone],
                [
                    'name'         => trim($data['client_name']),
                    'organization' => $data['organization'] ?: null,
                    'email'        => $data['client_email'] ?: null,
                ]
            );

            $year = (int)date('Y');
            DB::statement(
                'INSERT INTO jr_ticket_counters (ticket_year, last_number) VALUES (?, 1)
                 ON DUPLICATE KEY UPDATE last_number = last_number + 1',
                [$year]
            );
            $lastNum = DB::table('jr_ticket_counters')->where('ticket_year', $year)->value('last_number');
            $ticketNumber = 'JOK-' . $year . '-' . str_pad((string)$lastNum, 3, '0', STR_PAD_LEFT);

            $complaint = Complaint::create([
                'ticket_number' => $ticketNumber,
                'client_id'     => $client->id,
                'created_by'    => Auth::id(),
                'assigned_to'   => $assignedTo,
                'title'         => trim($data['title']),
                'description'   => trim($data['description']),
                'category'      => $data['category'],
                'priority'      => $priority,
                'status'        => 'En attente',
            ]);

            $this->logAudit($complaint->id, 'Réclamation créée', "Ticket {$ticketNumber} créé, priorité {$priority}.");

            if ($assignedTo) {
                $agentName = User::where('id', $assignedTo)->value('name');
                $this->logAudit($complaint->id, 'Réclamation assignée', "Assignée à {$agentName}.");
            }

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint->id)
            ->with('success', "Le ticket {$complaint->ticket_number} a été créé.");
    }

    // 4. Détail d'un ticket
    public function show(Complaint $complaint)
    {
        $this->ensureCanAccessComplaint($complaint);
        $relations = ['client', 'creator'];
        if (Auth::user()->role !== 'requester') {
            $relations = array_merge($relations, ['assignee', 'notes.user', 'logs.user']);
        }
        $complaint->load($relations);
        $agents = Auth::user()->role === 'super_admin'
            ? User::where('role', 'agent')->where('is_active', 1)->orderBy('name')->get()
            : collect();

        return view('complaints.show', compact('complaint', 'agents'));
    }

    // 5. Ajouter une note interne
    public function addNote(Request $request, Complaint $complaint)
    {
        $this->ensureCanAccessComplaint($complaint);
        abort_if(Auth::user()->role === 'requester', 403);
        $request->validate(['note' => 'required|string|max:5000']);

        ComplaintNote::create([
            'complaint_id' => $complaint->id,
            'user_id'      => Auth::id(),
            'note'         => trim($request->note),
        ]);

        $this->logAudit($complaint->id, 'Note de suivi ajoutée', trim($request->note));

        return back()->with('success', 'La note a été ajoutée à l’historique du ticket.');
    }

    // 6. Mettre à jour le statut
    public function updateStatus(Request $request, Complaint $complaint)
    {
        $this->ensureCanAccessComplaint($complaint);
        abort_if(Auth::user()->role === 'requester', 403);
        $request->validate([
            'status'        => 'required|in:En attente,En cours de traitement,Escaladée,Résolue,Fermée / Rejetée',
            'closed_reason' => 'nullable|string|max:2000',
        ]);

        if ($request->status === 'Fermée / Rejetée' && trim((string)$request->closed_reason) === '') {
            return back()->with('error', 'Indiquez le motif obligatoire avant de fermer ou rejeter le ticket.');
        }

        $ancienStatut = $complaint->status;
        $reason = ($request->status === 'Fermée / Rejetée') ? trim($request->closed_reason) : null;

        if ($request->status !== 'En attente' && !$complaint->first_response_at) {
            $complaint->first_response_at = now();
        }

        if ($request->status === 'Résolue' && !$complaint->resolved_at) {
            $complaint->resolved_at = now();
        } elseif ($request->status !== 'Résolue' && $request->status !== 'Fermée / Rejetée') {
            $complaint->resolved_at = null;
        }

        $complaint->status = $request->status;
        $complaint->closed_reason = $reason;
        $complaint->save();

        $detail = "Statut : {$ancienStatut} → {$request->status}" . ($reason ? ". Motif : {$reason}" : ".");
        $this->logAudit($complaint->id, 'Statut modifié', $detail);

        return back()->with('success', 'Le statut du ticket a été mis à jour.');
    }
    // 7. Réassigner un agent (Super Admin)
    public function assign(Request $request, Complaint $complaint)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        $assignedId = $request->filled('assigned_to') ? (int)$request->assigned_to : null;
        $assignedName = 'Aucun agent';

        if ($assignedId) {
            $agent = User::where('id', $assignedId)->where('role', 'agent')->where('is_active', 1)->firstOrFail();
            $assignedName = $agent->name;
        }

        $complaint->update(['assigned_to' => $assignedId]);
        $this->logAudit($complaint->id, 'Réclamation réassignée', "Assignée à {$assignedName}.");

        return back()->with('success', 'L’assignation du ticket a été mise à jour.');
    }

    // 8. Annuaire Clients
    public function clients(Request $request)
    {
        $user = Auth::user();
        $scopeClientComplaints = function ($query) use ($user) {
            if ($user->role === 'requester') {
                $query->where('created_by', $user->id);
            } elseif ($user->role !== 'super_admin') {
                $query->where('assigned_to', $user->id);
            }
        };

        if ($request->filled('id')) {
            $selectedClient = Client::whereHas('complaints', $scopeClientComplaints)
                ->findOrFail($request->id);
            $clientComplaints = $this->baseScopedQuery()->where('client_id', $selectedClient->id)->latest()->get();
            return view('clients.index', compact('selectedClient', 'clientComplaints'));
        }

        $clients = Client::whereHas('complaints', $scopeClientComplaints)
            ->withCount(['complaints' => $scopeClientComplaints])
            ->withMax(['complaints' => $scopeClientComplaints], 'created_at')
            ->having('complaints_count', '>', 0)
            ->orderByDesc('complaints_max_created_at')
            ->limit(200)
            ->get();

        return view('clients.index', compact('clients'));
    }

    // 9. Rapports & Export CSV sécurisé
    public function reports(Request $request)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        $query = Complaint::with(['client', 'assignee']);
        $filters = $this->applyFilters($query, $request);
        $complaints = $query->latest()->limit(200)->get();
        $agents = User::where('role', 'agent')->orderBy('name')->get();

        return view('reports.index', compact('complaints', 'filters', 'agents'));
    }

    public function exportCsv(Request $request)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        $query = Complaint::with(['client', 'creator', 'assignee']);
        $this->applyFilters($query, $request);

        $filename = 'jokalante-reclamations-' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Ticket', 'Plaignant', 'Téléphone', 'Entreprise / projet', 'Sujet', 'Description',
                'Catégorie', 'Priorité', 'Statut', 'Créé par', 'Agent assigné', 'Date de création',
                'Première réponse', 'Résolution', 'Motif de fermeture'
            ], ';', '"');

            $safe = fn($val) => ($val !== '' && preg_match('/^[\s]*[=+\-@]/', (string)$val)) ? "'" . $val : (string)$val;

            $query->orderByDesc('created_at')
                ->orderByDesc('id')
                ->chunk(500, function ($complaints) use ($output, $safe) {
                    foreach ($complaints as $c) {
                        fputcsv($output, array_map($safe, [
                            $c->ticket_number, $c->client->name ?? '', $c->client->phone ?? '', $c->client->organization ?? '',
                            $c->title, $c->description, $c->category, $c->priority, $c->status,
                            $c->creator->name ?? '', $c->assignee->name ?? '', $c->created_at,
                            $c->first_response_at, $c->resolved_at, $c->closed_reason
                        ]), ';', '"');
                    }
                });

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    // 10. Journal d'audit & Alertes SLA
    public function audit()
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);
        $auditRows = AuditLog::with(['user', 'complaint'])->latest()->limit(250)->get();
        return view('audit.index', compact('auditRows'));
    }

    public function notifications()
    {
        $overdue = $this->baseScopedQuery()
            ->with('client')
            ->whereIn('status', ['En attente', 'En cours de traitement', 'Escaladée'])
            ->whereIn('priority', ['Haute', 'Critique'])
            ->orderBy('created_at', 'asc')
            ->limit(100)
            ->get();

        return view('notifications.index', compact('overdue'));
    }
    public function notificationsJson()
    {
        $count = $this->baseScopedQuery()
            ->whereIn('status', ['En attente', 'En cours de traitement', 'Escaladée'])
            ->whereIn('priority', ['Haute', 'Critique'])
            ->count();

        return response()->json(['count' => $count]);
    }

    // Méthode privée de filtrage commun
    private function applyFilters($query, Request $request): array
    {
        $filters = [
            'q'        => trim((string)$request->get('q', '')),
            'status'   => (string)$request->get('status', ''),
            'priority' => (string)$request->get('priority', ''),
            'from'     => (string)$request->get('from', ''),
            'to'       => (string)$request->get('to', ''),
            'agent'    => (string)$request->get('agent', ''),
        ];

        if ($filters['q'] !== '') {
            $like = '%' . $filters['q'] . '%';
            $query->where(function ($q) use ($like) {
                $q->where('ticket_number', 'like', $like)
                  ->orWhere('title', 'like', $like)
                  ->orWhereHas('client', fn($c) => $c->where('name', 'like', $like)->orWhere('phone', 'like', $like));
            });
        }
        if ($filters['status'] !== '') $query->where('status', $filters['status']);
        if ($filters['priority'] !== '') $query->where('priority', $filters['priority']);
        if ($filters['from'] !== '') $query->whereDate('created_at', '>=', $filters['from']);
        if ($filters['to'] !== '') $query->whereDate('created_at', '<=', $filters['to']);
        if ($filters['agent'] !== '' && Auth::user()->role === 'super_admin') $query->where('assigned_to', (int)$filters['agent']);

        return $filters;
    }
}
