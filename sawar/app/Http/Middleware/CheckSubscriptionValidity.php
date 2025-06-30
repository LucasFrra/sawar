<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Utilisateur;

/**
 * Middleware CheckSubscriptionValidity
 *
 *   Si l’utilisateur est connecté **et** que la date `expire_le`
 *   de son abonnement est passée → on le redirige vers la page « plans ».
 *   Sinon, on laisse passer.
 */
class CheckSubscriptionValidity
{
    /**
     * Handle an incoming request.
     *
     * @param  Request  $request  Requête HTTP
     * @param  \Closure $next     Callback vers le prochain middleware
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('user_id')) {
            return $next($request);
        }

        $userId = session('user_id');

        $user = Utilisateur::find($userId);

        if (!$user) {
            session()->forget('user_id');
            return redirect()->route('login');
        }

        $expireLe = $user['expire_le'] ?? null;

        if (!$expireLe) {
            return redirect()->route('plan-tarif');
        }

        if (Carbon::parse($expireLe)->isPast()) {
            session()->forget(['user.abonnement', 'user.est_actif']);

            Utilisateur::update($userId, ['est_actif' => false]);

            return redirect()->route('plan-tarif')
                ->with('error', 'Abonnement a expiré, choisir un nouveau plan');
        }

        return $next($request);
    }
}
