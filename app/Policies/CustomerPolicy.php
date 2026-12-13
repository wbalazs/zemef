<?php

namespace App\Policies;

use App\User;
use App\Models\Customer;
use App\Models\CustomerCard\CustomerCard;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can see the items.
     *
     * @param  \App\User  $user
     * @return boolean
     */
    public function viewAny(User $user)
    {
        return $user->hasPermission('index', Customer::class);
    }

    /**
     * Determine whether the user can create items.
     *
     * @param  \App\User  $user
     * @return boolean
     */
    public function create(User $user)
    {
        return $user->hasPermission('create', Customer::class);
    }

    /**
     * Determine whether the user can update the item.
     *
     * @param  \App\User  $user
     * @param  \App\Item  $item
     * @return boolean
     */
    public function update(User $user, Customer $customer)
    {
        return $user->hasPermission('edit', Customer::class);
    }

    /**
     * Determine whether the user can edit the customer's card history.
     */
    public function editCardHistory(User $user, Customer $customer)
    {
        return $user->hasPermission('editCardHistory', Customer::class)
            || CustomerCard::allows($user, 'edit');
    }

    /**
     * Determine whether the user can delete the item.
     *
     * @param  \App\User  $user
     * @param  \App\Item  $item
     * @return boolean
     */
    public function delete(User $user, Customer $customer)
    {
        return $user->hasPermission('delete', Customer::class);
    }
}
