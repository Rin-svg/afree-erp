<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AccountWebController
{
    use HandlesOrgWeb;

    public function index(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        /** @var view-string $view */
        $view = 'org::org.accounts.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'users' => $accounts->listUsers(),
            'roles' => $accounts->listRoles(),
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        /** @var view-string $view */
        $view = 'org::org.accounts.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'account' => null,
            'roles' => $accounts->listRoles(),
        ]);
    }

    public function store(Request $request, AccountAdministration $accounts): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role_ids' => ['required', 'array', 'min:1', 'max:50'],
            'role_ids.*' => ['required', 'string', 'distinct'],
        ]);

        $accounts->createUser(
            (string) $validated['name'],
            (string) $validated['email'],
            (string) $validated['password'],
            self::roleIds($validated),
        );

        return redirect()
            ->route('org.accounts.index')
            ->with('status', __('org::ui.accounts.created'));
    }

    public function edit(
        Request $request,
        string $user,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        abort_unless($accounts->userExists($user), 404);
        $account = null;

        foreach ($accounts->listUsers() as $candidate) {
            if ($candidate['id'] === $user) {
                $account = $candidate;
                break;
            }
        }

        abort_if($account === null, 404);

        /** @var view-string $view */
        $view = 'org::org.accounts.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'account' => $account,
            'roles' => $accounts->listRoles(),
        ]);
    }

    public function update(Request $request, string $user, AccountAdministration $accounts): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'is_active' => ['required', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1', 'max:50'],
            'role_ids.*' => ['required', 'string', 'distinct'],
        ]);

        $accounts->updateUser(
            self::actorId($request),
            $user,
            (string) $validated['name'],
            (string) $validated['email'],
            filter_var($validated['is_active'], FILTER_VALIDATE_BOOL),
            self::roleIds($validated),
        );

        return redirect()
            ->route('org.accounts.index')
            ->with('status', __('org::ui.accounts.updated'));
    }

    public function resetMfa(Request $request, string $user, AccountAdministration $accounts): RedirectResponse
    {
        $accounts->resetMfa(self::actorId($request), $user);

        return redirect()
            ->route('org.accounts.index')
            ->with('status', __('org::ui.accounts.mfa_reset'));
    }

    private static function actorId(Request $request): string
    {
        $user = $request->user();

        return $user !== null ? (string) $user->getAuthIdentifier() : '';
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    private static function roleIds(array $validated): array
    {
        $ids = [];
        $raw = $validated['role_ids'] ?? [];

        if (is_array($raw)) {
            foreach ($raw as $id) {
                if (is_string($id) && $id !== '') {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
