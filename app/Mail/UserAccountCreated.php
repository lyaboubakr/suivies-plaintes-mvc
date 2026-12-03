<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserAccountCreated extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $roleLabel;

    public function __construct(User $user, string $roleLabel)
    {
        $this->user = $user;
        $this->roleLabel = $roleLabel;
    }

    public function build()
    {
        return $this->subject('Votre compte Jokalante est créé')
            ->view('emails.user-account-created')
            ->with([
                'userName' => $this->user->name,
                'roleLabel' => $this->roleLabel,
                'loginUrl' => route('login'),
            ]);
    }
}
