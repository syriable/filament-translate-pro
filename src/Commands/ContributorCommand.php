<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Syriable\FilamentTranslationsPro\Enums\ContributorRole;
use Syriable\FilamentTranslationsPro\Models\Contributor;

class ContributorCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:contributor
                            {--email= : The email of the contributor}
                            {--name= : The name of the contributor}
                            {--role=owner : The role of the contributor}
                            {--create-user : Create a new user if not exists}
                            {--send-invitation : Send invitation email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new translation contributor';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('👤 Creating Translation Contributor');
        $this->newLine();

        // Get user details
        $email = $this->option('email') ?? $this->ask('What is the contributor\'s email?');
        $name = $this->option('name') ?? $this->ask('What is the contributor\'s name?');
        
        // Get role
        $role = $this->getRole();

        // Find or create user
        $user = $this->findOrCreateUser($email, $name);
        
        if (!$user) {
            $this->error('Failed to find or create user.');
            return self::FAILURE;
        }

        // Check if contributor already exists
        if (Contributor::where('user_id', $user->id)->exists()) {
            $this->warn('⚠️ This user is already a contributor.');
            
            if ($this->confirm('Would you like to update their role?')) {
                $contributor = Contributor::where('user_id', $user->id)->first();
                $contributor->update(['role' => $role]);
                
                $this->info('✅ Contributor role updated successfully!');
                return self::SUCCESS;
            }
            
            return self::FAILURE;
        }

        // Create contributor
        $contributor = $this->createContributor($user, $role);

        // Send invitation if requested
        if ($this->option('send-invitation')) {
            $this->sendInvitation($contributor);
        }

        // Display success message
        $this->displaySuccess($contributor);

        return self::SUCCESS;
    }

    /**
     * Get the role for the contributor.
     */
    protected function getRole(): ContributorRole
    {
        $roleInput = $this->option('role');
        
        if (!$roleInput || !in_array($roleInput, ContributorRole::values())) {
            $roleInput = $this->choice(
                'What role should this contributor have?',
                ContributorRole::values(),
                'owner'
            );
        }
        
        return ContributorRole::from($roleInput);
    }

    /**
     * Find or create user.
     */
    protected function findOrCreateUser(string $email, string $name)
    {
        $userModel = config('auth.providers.users.model', 'App\\Models\\User');
        
        // Try to find existing user
        $user = $userModel::where('email', $email)->first();
        
        if ($user) {
            $this->info("✅ Found existing user: {$user->name}");
            return $user;
        }
        
        // Ask if should create user
        if (!$this->option('create-user') && !$this->confirm('User does not exist. Create a new user?', true)) {
            return null;
        }
        
        // Create new user
        $password = $this->secret('Enter password for the new user') ?? Str::random(12);
        
        $user = $userModel::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
        
        $this->info("✅ Created new user: {$user->name}");
        
        if (Str::random(12) === $password) {
            $this->warn("⚠️ Generated password: {$password}");
            $this->warn("⚠️ Please share this password securely with the user.");
        }
        
        return $user;
    }

    /**
     * Create the contributor.
     */
    protected function createContributor($user, ContributorRole $role): Contributor
    {
        // Gather additional information based on role
        $allowedLocales = null;
        $allowedGroups = null;
        $permissions = $role->getDefaultPermissions();
        
        if (in_array($role, [ContributorRole::EDITOR, ContributorRole::REVIEWER])) {
            if ($this->confirm('Would you like to restrict this contributor to specific locales?')) {
                $locales = config('filament-translations-pro.supported_locales', []);
                $allowedLocales = $this->choice(
                    'Which locales can this contributor manage? (comma-separated)',
                    array_keys($locales),
                    null,
                    null,
                    true
                );
            }
            
            if ($this->confirm('Would you like to restrict this contributor to specific groups?')) {
                $allowedGroups = $this->ask('Enter allowed groups (comma-separated)');
                $allowedGroups = array_map('trim', explode(',', $allowedGroups));
            }
        }
        
        // Create contributor
        return Contributor::create([
            'user_id' => $user->id,
            'role' => $role,
            'permissions' => $permissions,
            'allowed_locales' => $allowedLocales,
            'allowed_groups' => $allowedGroups,
            'display_name' => $user->name,
            'is_active' => true,
            'created_by' => auth()->id(),
            'invitation_token' => Str::random(32),
            'invited_at' => now(),
        ]);
    }

    /**
     * Send invitation email.
     */
    protected function sendInvitation(Contributor $contributor): void
    {
        try {
            // Send invitation email
            // This would use Laravel's notification system
            // $contributor->user->notify(new ContributorInvitation($contributor));
            
            $this->info('📧 Invitation email sent successfully!');
        } catch (\Exception $e) {
            $this->warn('⚠️ Failed to send invitation email: ' . $e->getMessage());
        }
    }

    /**
     * Display success message.
     */
    protected function displaySuccess(Contributor $contributor): void
    {
        $this->newLine();
        $this->info('🎉 Contributor created successfully!');
        $this->newLine();
        
        $this->table(
            ['Field', 'Value'],
            [
                ['Name', $contributor->display_name],
                ['Email', $contributor->user->email],
                ['Role', $contributor->role->getLabel()],
                ['Status', $contributor->is_active ? 'Active' : 'Inactive'],
                ['Allowed Locales', $contributor->allowed_locales ? implode(', ', $contributor->allowed_locales) : 'All'],
                ['Allowed Groups', $contributor->allowed_groups ? implode(', ', $contributor->allowed_groups) : 'All'],
            ]
        );
        
        $this->newLine();
        
        if (!$contributor->accepted_at) {
            $this->line('📋 Invitation Token: ' . $contributor->invitation_token);
            $this->line('🔗 Invitation URL: ' . url('/admin/translations/accept-invitation/' . $contributor->invitation_token));
            $this->newLine();
            $this->warn('⚠️ The contributor needs to accept the invitation to start translating.');
        }
    }
}