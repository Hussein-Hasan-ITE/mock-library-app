<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // HasApiTokens: Sanctum tokens. Notifiable: $user->notify(...) and $user->notifications.
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Columns that may be filled with User::create([...]).
     * 'role' is NOT here on purpose: a borrower must never be able to
     * register as an owner by sending "role": "owner".
     */
    protected $fillable = [
        'name',
        'mobile',
        'password',
        'fcm_token',
    ];

    /**
     * New users are borrowers unless a seeder says otherwise.
     */
    protected $attributes = [
        'role' => 'borrower',
    ];

    /**
     * Never included when the model is turned into JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'fcm_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // hashed automatically when set
            'role' => UserRole::class,
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isBorrower(): bool
    {
        return $this->role === UserRole::Borrower;
    }

    /** A borrower's orders (one-to-many). */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The books in this borrower's cart (many-to-many through cart_books). */
    public function cartBooks(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'cart_books')->withTimestamps();
    }

    /** This borrower's favorite books (many-to-many through favorites). */
    public function favoriteBooks(): BelongsToMany
    {
        // as('favorite'): the pivot row is reached as $book->favorite (e.g. its created_at).
        return $this->belongsToMany(Book::class, 'favorites')->as('favorite')->withTimestamps();
    }

    /**
     * Where Laravel's notification system finds the phone's FCM token.
     * Used by App\Notifications\Channels\FcmChannel.
     */
    public function routeNotificationForFcm(): ?string
    {
        return $this->fcm_token;
    }
}
