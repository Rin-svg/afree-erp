<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\Reservations\ReleaseReservation;
use Afree\Inventory\Domain\Reservations\ReservationStatus;
use Afree\Inventory\Infrastructure\Reservation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Écran web des réservations : lecture, filtres simples et libération. */
final class ReservationPageController
{
    public function index(Request $request, Navigation $navigation): View
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        $query = Reservation::query();

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(static function (Builder $builder) use ($term): void {
                $builder->where('sales_order_id', 'like', $term)
                    ->orWhere('product_id', 'like', $term)
                    ->orWhere('warehouse_id', 'like', $term);
            });
        }

        if (in_array($status, array_column(ReservationStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $reservations = $query->orderByDesc('created_at')->limit(50)->get();

        /** @var view-string $view */
        $view = 'afree_inventory::reservations';

        return view($view, [
            'navigation' => $navigation->for($user),
            'reservations' => $reservations,
            'search' => $search,
            'status' => $status,
            'counts' => [
                'confirmed' => Reservation::query()->where('status', ReservationStatus::Confirmed->value)->count(),
                'delivered' => Reservation::query()->where('status', ReservationStatus::Delivered->value)->count(),
                'refused' => Reservation::query()->where('status', ReservationStatus::Refused->value)->count(),
                'released' => Reservation::query()->where('status', ReservationStatus::Released->value)->count(),
            ],
        ]);
    }

    public function release(string $reservation, ReleaseReservation $releaseReservation): RedirectResponse
    {
        try {
            $releaseReservation($reservation);
        } catch (ModelNotFoundException) {
            return redirect('/inventory')
                ->with('error', 'Réservation introuvable dans votre organisation.');
        } catch (RuntimeException $exception) {
            // Ligne de stock absente ou verrouillée : on l'enregistre, mais on
            // n'affiche jamais le détail SQL à l'utilisateur.
            report($exception);

            return redirect('/inventory')
                ->with('error', 'Libération impossible : la ligne de stock de ce produit est introuvable.');
        }

        return redirect('/inventory')
            ->with('status', 'Réservation libérée : la quantité est revenue au stock.');
    }
}
