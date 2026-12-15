<?php

declare(strict_types=1);

namespace Afree\Ui\Test\Http\Controllers;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Ui\Test\Infrastructure\TeamNote;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TeamNotesController
{
    public function index(
        Request $request,
        Navigation $navigation,
    ): View {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        $notes = TeamNote::query()
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        /** @var view-string $view */
        $view = 'afree_ui_test::dashboard';

        return view($view, [
            'navigation' => $navigation->for($user),
            'notes' => $notes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'content' => ['required', 'string', 'max:500'],
        ], [
            'content.required' => 'Saisissez une note avant de l’ajouter.',
            'content.max' => 'La note ne peut pas dépasser 500 caractères.',
        ]);

        TeamNote::query()->create([
            'user_id' => $this->userId($request),
            'content' => $attributes['content'],
        ]);

        return redirect('/ui-test')->with('status', 'Note ajoutée à l’espace de l’équipe.');
    }

    public function destroy(
        Request $request,
        string $note,
    ): RedirectResponse {
        TeamNote::query()
            ->where('user_id', $this->userId($request))
            ->findOrFail($note)
            ->delete();

        return redirect('/ui-test')->with('status', 'Note supprimée.');
    }

    private function userId(Request $request): string
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        return (string) $user->getAuthIdentifier();
    }
}
