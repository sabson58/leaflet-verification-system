<?php

namespace App\Policies;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Models\User;
use App\Services\SettingsService;

class LeafletPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leaflets.view-any') || $user->can('leaflets.create');
    }

    public function view(User $user, Leaflet $leaflet): bool
    {
        return $user->can('leaflets.view-any') || $leaflet->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->can('leaflets.create');
    }

    public function update(User $user, Leaflet $leaflet): bool
    {
        if ($leaflet->trashed() || ! $leaflet->status->isEditable()) {
            return false;
        }

        return $user->can('leaflets.update-any')
            || ($user->can('leaflets.update') && $leaflet->isOwnedBy($user));
    }

    public function submit(User $user, Leaflet $leaflet): bool
    {
        return $leaflet->status === LeafletStatus::Draft
            && ! $leaflet->trashed()
            && $user->can('leaflets.submit')
            && ($leaflet->isOwnedBy($user) || $user->can('leaflets.update-any'));
    }

    /**
     * Reviewing covers approve / reject / request corrections. Separation of
     * duties: a reviewer may not review a leaflet they created or submitted
     * unless granted `leaflets.approve-own` or self-approval is enabled.
     */
    public function review(User $user, Leaflet $leaflet): bool
    {
        if ($leaflet->status !== LeafletStatus::Pending || ! $user->can('leaflets.approve')) {
            return false;
        }

        $isOwn = $leaflet->isOwnedBy($user) || (int) $leaflet->submitted_by === (int) $user->id;

        return ! $isOwn
            || $user->can('leaflets.approve-own')
            || app(SettingsService::class)->bool('allow_self_approval');
    }

    public function revoke(User $user, Leaflet $leaflet): bool
    {
        return $user->can('leaflets.revoke')
            && in_array($leaflet->status, [LeafletStatus::Active, LeafletStatus::Approved, LeafletStatus::Expired], true);
    }

    public function restore(User $user, Leaflet $leaflet): bool
    {
        return $user->can('leaflets.restore') && $leaflet->status === LeafletStatus::Revoked;
    }

    public function replaceDocument(User $user, Leaflet $leaflet): bool
    {
        return $user->can('leaflets.replace-document')
            && in_array($leaflet->status, [LeafletStatus::Active, LeafletStatus::Approved], true);
    }

    public function downloadDocument(User $user, Leaflet $leaflet): bool
    {
        return $user->can('leaflets.download') && $this->view($user, $leaflet);
    }

    public function viewQr(User $user, Leaflet $leaflet): bool
    {
        return $user->can('qr.view') && $this->view($user, $leaflet) && $leaflet->status->isApprovedFamily();
    }

    public function generateQr(User $user, Leaflet $leaflet): bool
    {
        return $user->can('qr.generate') && $this->view($user, $leaflet) && $leaflet->status->isApprovedFamily();
    }

    public function regenerateQr(User $user, Leaflet $leaflet): bool
    {
        return $user->can('qr.regenerate') && $leaflet->status->isApprovedFamily() && $leaflet->status !== LeafletStatus::Revoked;
    }

    /** Only leaflets that never entered public circulation may be archived. */
    public function delete(User $user, Leaflet $leaflet): bool
    {
        return ! $leaflet->trashed()
            && in_array($leaflet->status, [LeafletStatus::Draft, LeafletStatus::Rejected], true)
            && $user->can('leaflets.delete')
            && ($user->can('leaflets.view-any') || $leaflet->isOwnedBy($user));
    }

    public function unarchive(User $user, Leaflet $leaflet): bool
    {
        return $leaflet->trashed() && $user->can('leaflets.restore');
    }
}
