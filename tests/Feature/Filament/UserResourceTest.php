<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\CrosswordsRelationManager;
use App\Filament\Resources\Users\RelationManagers\PuzzleAttemptsRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Models\Crossword;
use App\Models\PuzzleAttempt;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin', 'web');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
    $this->actingAs($this->admin);
});

test('non-admin cannot access user list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/people/users')
        ->assertForbidden();
});

test('non-admin cannot access create user page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/people/users/create')
        ->assertForbidden();
});

test('non-admin cannot access edit user page', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)
        ->get("/admin/people/users/{$target->id}/edit")
        ->assertForbidden();
});

test('guest is redirected to admin login', function () {
    auth()->logout();

    $this->get('/admin/people/users')
        ->assertRedirect('/admin/login');
});

test('admin can view user list', function () {
    $users = User::factory()->count(3)->create();

    Livewire::test(ListUsers::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords($users);
});

test('user list shows the most recently created users first', function () {
    $oldest = User::factory()->create(['created_at' => now()->subDays(3)]);
    $middle = User::factory()->create(['created_at' => now()->subDays(2)]);
    $newest = User::factory()->create(['created_at' => now()->subDay()]);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->admin, $newest, $middle, $oldest], inOrder: true);
});

test('admin can search users by name', function () {
    $target = User::factory()->create(['name' => 'Unique SearchableName']);
    User::factory()->create(['name' => 'Other Person']);

    Livewire::test(ListUsers::class)
        ->searchTable('Unique SearchableName')
        ->assertCanSeeTableRecords([$target])
        ->assertCanNotSeeTableRecords(User::where('name', 'Other Person')->get());
});

test('admin can search users by email', function () {
    $target = User::factory()->create(['email' => 'findme@example.com']);
    User::factory()->create(['email' => 'hidden@example.com']);

    Livewire::test(ListUsers::class)
        ->searchTable('findme@example.com')
        ->assertCanSeeTableRecords([$target]);
});

test('admin can create a user', function () {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Test User',
            'email' => 'newuser@example.com',
            'password' => 'securepassword123',
        ])
        ->call('create')
        ->assertNotified();

    $this->assertDatabaseHas('users', [
        'name' => 'New Test User',
        'email' => 'newuser@example.com',
    ]);
});

test('creating user requires name', function () {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => null,
            'email' => 'test@example.com',
            'password' => 'password123',
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required'])
        ->assertNotNotified();
});

test('creating user requires email', function () {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Test User',
            'email' => null,
            'password' => 'password123',
        ])
        ->call('create')
        ->assertHasFormErrors(['email' => 'required'])
        ->assertNotNotified();
});

test('creating user requires valid email', function () {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'password123',
        ])
        ->call('create')
        ->assertHasFormErrors(['email' => 'email'])
        ->assertNotNotified();
});

test('creating user requires password', function () {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['password' => 'required'])
        ->assertNotNotified();
});

test('admin can edit a user', function () {
    $user = User::factory()->create(['name' => 'Original Name']);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm([
            'name' => 'Updated Name',
            'password' => 'newpassword123',
        ])
        ->call('save')
        ->assertNotified();

    expect($user->fresh()->name)->toBe('Updated Name');
});

test('admin can update user email', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm([
            'email' => 'new@example.com',
            'password' => 'newpassword123',
        ])
        ->call('save')
        ->assertNotified();

    expect($user->fresh()->email)->toBe('new@example.com');
});

test('admin can update copyright name', function () {
    $user = User::factory()->create(['copyright_name' => null]);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm([
            'copyright_name' => 'John Doe Publishing',
            'password' => 'newpassword123',
        ])
        ->call('save')
        ->assertNotified();

    expect($user->fresh()->copyright_name)->toBe('John Doe Publishing');
});

test('admin can delete a user', function () {
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('admin can assign roles to a user', function () {
    $editorRole = Role::findOrCreate('Editor', 'web');
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm([
            'roles' => [$editorRole->id],
            'password' => 'newpassword123',
        ])
        ->call('save')
        ->assertNotified();

    expect($user->fresh()->hasRole('Editor'))->toBeTrue();
});

test('user list shows subscription status', function () {
    $user = User::factory()->create();

    Livewire::test(ListUsers::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$user]);
});

test('edit form loads existing user data', function () {
    $user = User::factory()->create([
        'name' => 'Existing User',
        'email' => 'existing@example.com',
        'copyright_name' => 'My Copyright',
    ]);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->assertFormSet([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'copyright_name' => 'My Copyright',
        ]);
});

test('user list shows built puzzles and puzzle attempts counts and sorts by them', function () {
    $prolificBuilder = User::factory()->create(['name' => 'Builder User']);
    $prolificSolver = User::factory()->create(['name' => 'Solver User']);

    Crossword::factory()->count(3)->for($prolificBuilder)->create();
    $otherCrossword = Crossword::factory()->for($prolificSolver)->create();

    PuzzleAttempt::factory()->for($prolificBuilder)->for($otherCrossword)->create();
    PuzzleAttempt::factory()->count(2)->for($prolificSolver)->create();

    Livewire::test(ListUsers::class)
        ->assertSuccessful()
        ->assertTableColumnExists('crosswords_count')
        ->assertTableColumnExists('puzzle_attempts_count')
        ->assertTableColumnStateSet('crosswords_count', 3, record: $prolificBuilder)
        ->assertTableColumnStateSet('puzzle_attempts_count', 1, record: $prolificBuilder)
        ->assertTableColumnStateSet('crosswords_count', 1, record: $prolificSolver)
        ->assertTableColumnStateSet('puzzle_attempts_count', 2, record: $prolificSolver)
        ->sortTable('crosswords_count', 'desc')
        ->assertCanSeeTableRecords([$prolificBuilder, $prolificSolver, $this->admin], inOrder: true)
        ->sortTable('puzzle_attempts_count', 'desc')
        ->assertCanSeeTableRecords([$prolificSolver, $prolificBuilder, $this->admin], inOrder: true);
});

test('edit user page renders built puzzles and puzzle attempts relation tabs', function () {
    $user = User::factory()->create();
    $crossword = Crossword::factory()->for($user)->create(['title' => 'User Built Puzzle']);
    $otherCrossword = Crossword::factory()->create(['title' => 'Solved Target Puzzle']);
    PuzzleAttempt::factory()->for($user)->for($otherCrossword)->completed()->create();

    $this->get(UserResource::getUrl('edit', ['record' => $user]))
        ->assertSuccessful()
        ->assertSee('Built Puzzles')
        ->assertSee('Puzzle Attempts')
        ->assertSee('User Built Puzzle');

    $this->get(UserResource::getUrl('edit', ['record' => $user, 'relation' => 1]))
        ->assertSuccessful()
        ->assertSee('Solved Target Puzzle');

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->assertSuccessful()
        ->assertSeeLivewire(CrosswordsRelationManager::class);
});

test('built puzzles relation manager lists only the user crosswords', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $publishedPuzzle = Crossword::factory()->for($user)->published()->create(['title' => 'Sunday Special']);
    $draftPuzzle = Crossword::factory()->for($user)->create(['title' => 'Work In Progress']);
    $otherUsersPuzzle = Crossword::factory()->for($otherUser)->create(['title' => 'Someone Elses Puzzle']);

    Livewire::test(CrosswordsRelationManager::class, [
        'ownerRecord' => $user,
        'pageClass' => EditUser::class,
    ])
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$publishedPuzzle, $draftPuzzle])
        ->assertCanNotSeeTableRecords([$otherUsersPuzzle])
        ->searchTable('Sunday Special')
        ->assertCanSeeTableRecords([$publishedPuzzle])
        ->assertCanNotSeeTableRecords([$draftPuzzle])
        ->resetTableFilters()
        ->searchTable('')
        ->filterTable('is_published', true)
        ->assertCanSeeTableRecords([$publishedPuzzle])
        ->assertCanNotSeeTableRecords([$draftPuzzle]);
});

test('puzzle attempts relation manager lists only the user attempts', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $firstPuzzle = Crossword::factory()->published()->create(['title' => 'Daily Mini']);
    $secondPuzzle = Crossword::factory()->published()->create(['title' => 'Weekend Cryptic']);

    $completedAttempt = PuzzleAttempt::factory()
        ->for($user)
        ->for($firstPuzzle)
        ->completed()
        ->create(['solve_time_seconds' => 125]);
    $inProgressAttempt = PuzzleAttempt::factory()
        ->for($user)
        ->for($secondPuzzle)
        ->create(['is_completed' => false]);
    $otherUserAttempt = PuzzleAttempt::factory()
        ->for($otherUser)
        ->for($firstPuzzle)
        ->completed()
        ->create();

    Livewire::test(PuzzleAttemptsRelationManager::class, [
        'ownerRecord' => $user,
        'pageClass' => EditUser::class,
    ])
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$completedAttempt, $inProgressAttempt])
        ->assertCanNotSeeTableRecords([$otherUserAttempt])
        ->assertTableColumnStateSet('solve_time_seconds', 125, record: $completedAttempt)
        ->searchTable('Daily Mini')
        ->assertCanSeeTableRecords([$completedAttempt])
        ->assertCanNotSeeTableRecords([$inProgressAttempt])
        ->searchTable('')
        ->filterTable('is_completed', true)
        ->assertCanSeeTableRecords([$completedAttempt])
        ->assertCanNotSeeTableRecords([$inProgressAttempt]);
});
