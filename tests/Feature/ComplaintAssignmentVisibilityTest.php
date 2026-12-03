<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Complaint;
use App\Models\User;
use App\Mail\UserAccountCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ComplaintAssignmentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_lists_only_complaints_assigned_to_them(): void
    {
        $agent = $this->createUser('agent@example.test');
        $otherAgent = $this->createUser('other-agent@example.test');

        $this->createComplaint($agent, $agent, 'JOK-OWN-001');
        $this->createComplaint($agent, $otherAgent, 'JOK-OTHER-001');
        $this->createComplaint($agent, null, 'JOK-UNASSIGNED-001');

        $response = $this->actingAsActive($agent)->get(route('complaints.index'));

        $response->assertOk()
            ->assertSee('JOK-OWN-001')
            ->assertDontSee('JOK-OTHER-001')
            ->assertDontSee('JOK-UNASSIGNED-001');
    }

    public function test_agent_cannot_open_or_update_another_agents_or_unassigned_complaints(): void
    {
        $agent = $this->createUser('agent@example.test');
        $otherAgent = $this->createUser('other-agent@example.test');
        $otherComplaint = $this->createComplaint($agent, $otherAgent, 'JOK-OTHER-001');
        $unassignedComplaint = $this->createComplaint($agent, null, 'JOK-UNASSIGNED-001');

        foreach ([$otherComplaint, $unassignedComplaint] as $complaint) {
            $this->actingAsActive($agent)
                ->get(route('complaints.show', $complaint))
                ->assertNotFound();

            $this->post(route('complaints.addNote', $complaint), ['note' => 'Accès interdit'])
                ->assertNotFound();

            $this->post(route('complaints.updateStatus', $complaint), ['status' => 'Résolue'])
                ->assertNotFound();
        }
    }

    public function test_client_directory_contains_only_clients_with_complaints_assigned_to_agent(): void
    {
        $agent = $this->createUser('agent@example.test');
        $otherAgent = $this->createUser('other-agent@example.test');

        $this->createComplaint($agent, $agent, 'JOK-OWN-001', 'Client visible');
        $this->createComplaint($agent, $otherAgent, 'JOK-OTHER-001', 'Client non visible');
        $this->createComplaint($agent, null, 'JOK-UNASSIGNED-001', 'Client sans assignation');

        $response = $this->actingAsActive($agent)->get(route('clients.index'));

        $response->assertOk()
            ->assertSee('Client visible')
            ->assertDontSee('Client non visible')
            ->assertDontSee('Client sans assignation');
    }

    public function test_requester_only_sees_complaints_they_created(): void
    {
        $requester = $this->createUser('requester@example.test');
        $requester->role = 'requester';
        $requester->save();
        $otherUser = $this->createUser('other@example.test');

        $ownComplaint = $this->createComplaint($requester, null, 'JOK-REQUESTER-001');
        $otherComplaint = $this->createComplaint($otherUser, null, 'JOK-REQUESTER-OTHER-001');

        $this->actingAsActive($requester)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee($ownComplaint->ticket_number)
            ->assertDontSee($otherComplaint->ticket_number);

        $this->get(route('complaints.show', $ownComplaint))
            ->assertOk()
            ->assertSee($ownComplaint->description)
            ->assertSee($ownComplaint->status);

        $this->get(route('complaints.create'))
            ->assertOk()
            ->assertDontSee('name="priority"')
            ->assertDontSee('name="assigned_to"');

        $this->get(route('complaints.show', $otherComplaint))->assertNotFound();
        $this->post(route('complaints.addNote', $ownComplaint), ['note' => 'Note interdite'])->assertForbidden();
        $this->post(route('complaints.updateStatus', $ownComplaint), ['status' => 'Résolue'])->assertForbidden();
    }

    public function test_requester_cannot_submit_priority_or_assignment_values(): void
    {
        $requester = $this->createUser('requester@example.test');
        $requester->role = 'requester';
        $requester->save();
        $agent = $this->createUser('agent@example.test');

        $this->actingAsActive($requester)
            ->post(route('complaints.store'), [
                'client_name' => 'Client test',
                'client_phone' => '+221 77 000 00 00',
                'title' => 'Réclamation test',
                'category' => 'Autre',
                'description' => 'Description détaillée',
                'priority' => 'Critique',
                'assigned_to' => $agent->id,
            ])
            ->assertSessionHasErrors(['priority', 'assigned_to']);
    }

    public function test_new_account_creation_sends_a_welcome_email_without_the_password(): void
    {
        Mail::fake();

        $admin = $this->createUser('admin@example.test');
        $admin->role = 'super_admin';
        $admin->save();
        $email = 'new-requester@example.test';

        $this->actingAsActive($admin)
            ->post(route('users.store'), [
                'name' => 'Nouveau demandeur',
                'email' => $email,
                'password' => 'Temporary-Password-123',
                'role' => 'requester',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(UserAccountCreated::class, function (UserAccountCreated $mail) use ($email) {
            return $mail->hasTo($email)
                && $mail->roleLabel === 'demandeur'
                && !property_exists($mail, 'password');
        });
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'password_hash' => bcrypt('password'),
            'role' => 'agent',
            'is_active' => true,
        ]);
    }

    private function actingAsActive(User $user): self
    {
        return $this->actingAs($user)->withSession([
            'auth.session_version' => (string) $user->getRememberToken(),
        ]);
    }

    private function createComplaint(User $creator, ?User $assignee, string $ticketNumber, string $clientName = 'Test client'): Complaint
    {
        $client = Client::create([
            'name' => $clientName,
            'phone' => $ticketNumber,
        ]);

        return Complaint::create([
            'ticket_number' => $ticketNumber,
            'client_id' => $client->id,
            'created_by' => $creator->id,
            'assigned_to' => $assignee ? $assignee->id : null,
            'title' => $ticketNumber,
            'description' => 'Description du ticket de test',
            'category' => 'Autre',
            'priority' => 'Moyenne',
            'status' => 'En attente',
        ]);
    }
}
