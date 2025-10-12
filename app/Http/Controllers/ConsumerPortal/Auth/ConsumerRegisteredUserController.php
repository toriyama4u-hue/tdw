<?php

namespace App\Http\Controllers\ConsumerPortal\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Barangay as AdminBarangay;
use App\Models\Consumer as AdminConsumer;
use App\ConsumerPortal\Models\Consumer as ConsumerProfile;
use App\ConsumerPortal\Models\Barangay as ConsumerBarangay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ConsumerRegisteredUserController extends Controller
{
    public function create()
    {
        // Ensure barangays are available to select; seed defaults if none exist
        if (!ConsumerBarangay::query()->exists()) {
            $defaults = [
                'Poblacion',
                'Baluarte',
                'Casinglot',
                'Gracia',
                'Mohon',
                'Natumolan',
                'Rosario',
                'Sta. Ana',
                'Sta. Cruz',
                'Sugbongcogon',
            ];

            foreach ($defaults as $name) {
                ConsumerBarangay::query()->firstOrCreate(
                    ['name' => $name],
                    ['status' => 'active', 'description' => null]
                );
            }
        }

        // Load barangays for the dropdown
        $barangays = ConsumerBarangay::orderBy('name')->get(['id', 'name']);
        return view('consumer.auth.register', compact('barangays'));
    }

    public function store(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255',
                Rule::unique(ConsumerProfile::class, 'name')
                    ->withoutTrashed()
            ],
            'phone' => [
                'required', 
                'regex:/^\\d{11}$/',
                Rule::unique(ConsumerProfile::class, 'phone')
                    ->withoutTrashed()
            ],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')
                    ->withoutTrashed(),
                Rule::unique(ConsumerProfile::class, 'email')
                    ->withoutTrashed()
            ],
            'address' => ['required', 'string', 'max:500'],
            'barangay_id' => ['required', 'integer'],
            'sitio' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 
                'string', 
                'max:50', 
                Rule::unique(User::class, 'username')
                    ->withoutTrashed()
            ],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
        ], [
            'name.unique' => 'This name is already registered. Please use a different name.',
            'phone.unique' => 'This phone number is already registered. Please use a different phone number.',
            'email.unique' => 'This email address is already registered. Please use a different email.',
            'username.unique' => 'This username is already taken. Please choose a different username.',
        ]);
    
        // Validate barangay exists in the consumer database
        $barangay = ConsumerBarangay::query()->findOrFail($validated['barangay_id']);

    
        // Always enforce consumer role here (no cross-over with admin creation).
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'consumer',
        ]);
    
        // Create consumer profile in the consumer database
        // Validation already ensures no duplicates exist
        ConsumerProfile::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'sitio' => $validated['sitio'],
            'status' => 'active',
            'barangay_id' => $barangay->id,
        ]);

        // Mirror barangay to Admin DB and attach to user
        $adminBarangay = AdminBarangay::query()->firstOrCreate(
            ['name' => $barangay->name],
            ['status' => 'active', 'description' => null]
        );
        $user->setAttribute('barangay_id', $adminBarangay->id);
        $user->save();


        // Mirror a Consumer record into Admin DB so it appears under Admin -> Records -> Consumers
        try {
            // Use a combination of email and phone to ensure uniqueness
            $identifier = [
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone']
            ];

            // Remove null values for the query
            $searchCriteria = array_filter($identifier);

            if (empty($searchCriteria)) {
                // If no email or phone, use name as identifier
                $searchCriteria = ['name' => $validated['name']];
            }

            AdminConsumer::query()->updateOrCreate(
                $searchCriteria,
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'],
                    'address' => $validated['address'],
                    'sitio' => $validated['sitio'],
                    'status' => 'active',
                    'barangay_id' => $adminBarangay->id,
                ]
            );

            Log::info('Consumer synced to admin database', [
                'consumer_name' => $validated['name'],
                'admin_barangay_id' => $adminBarangay->id,
                'search_criteria' => $searchCriteria
            ]);

        } catch (\Throwable $e) {
            Log::error('Failed to sync consumer to admin database', [
                'consumer_name' => $validated['name'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Don't fail the registration, just log the error
            // The consumer account is still created successfully
        }
    
        // Log successful registration and sync
        Log::info('Consumer registration completed', [
            'user_id' => $user->id,
            'consumer_name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'admin_consumer_created' => true
        ]);

        // Verify sync worked by checking if admin consumer exists
        $adminConsumerCheck = AdminConsumer::where('phone', $validated['phone'])
            ->orWhere('email', $validated['email'] ?? null)
            ->first();

        if ($adminConsumerCheck) {
            Log::info('Admin consumer sync verified', [
                'admin_consumer_id' => $adminConsumerCheck->id,
                'consumer_name' => $adminConsumerCheck->name,
                'account_number' => $adminConsumerCheck->account_number,
                'current_tag_number' => $adminConsumerCheck->current_tag_number
            ]);
        } else {
            Log::warning('Admin consumer sync may have failed - no matching record found', [
                'search_email' => $validated['email'],
                'search_phone' => $validated['phone']
            ]);
        }

        // Additional verification: Check if consumer appears in admin consumers list
        $totalAdminConsumers = AdminConsumer::count();
        $totalConsumerUsers = User::where('role', 'consumer')->count();

        Log::info('Portal connection verification', [
            'total_admin_consumers' => $totalAdminConsumers,
            'total_consumer_role_users' => $totalConsumerUsers,
            'connection_status' => $adminConsumerCheck ? 'CONNECTED' : 'DISCONNECTED'
        ]);

        // Do not auto-login. Show animated prompt, then redirect to Consumer login.
        return view('auth.prompt', [
            'title'      => 'Creating your account...',
            'success'    => 'Account created successfully! Redirecting to sign in...',
            'redirectTo' => route('consumer.login'),
            'preDelay'   => 800,
            'postDelay'  => 1200,
        ]);
    }
}
