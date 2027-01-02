<?php

namespace App\Policies;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * 1件のチャンネルの操作の可否（permissions-api.md「判定の順番」）。
 * 見られるか（404）を先に見て、次に権限（403）を見る。404 には理由を渡さない。
 */
class ChannelPolicy
{
    public function view(User $user, Channel $channel): Response
    {
        if ($channel->isPublic() || $channel->members()->whereKey($user->id)->exists()) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function update(User $user, Channel $channel): Response
    {
        return $this->creatorOnly($user, $channel);
    }

    public function delete(User $user, Channel $channel): Response
    {
        return $this->creatorOnly($user, $channel);
    }

    private function creatorOnly(User $user, Channel $channel): Response
    {
        $view = $this->view($user, $channel);
        if ($view->denied()) {
            return $view;
        }

        return $channel->isCreatedBy($user) ? Response::allow() : Response::deny();
    }
}
