<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FlowStep;
use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Components\Notification;
use Caelrik\Ui\Data\InvalidStepChange;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Editable diagram example: people add, change, link and delete the steps of a flow.
 *
 * The forms post with _method (PATCH, DELETE) and _token, which Laravel reads natively; the
 * diagram's script sends the same forms with the X-CSRF-TOKEN header. Every change redirects
 * back to the page (303), which draws the diagram again; the script puts it in place. Add
 * authorization (policies, gates or middleware) to these routes in a real application.
 */
final class CaelrikDiagramController extends Controller
{
    private const SAMPLE = [
        ['text' => 'Submit a leave request', 'shape' => 'terminal', 'color' => null, 'next' => [2 => null]],
        [
            'text' => 'Does the manager approve?', 'shape' => 'decision', 'color' => null,
            'next' => [3 => 'Yes', 4 => 'No'],
        ],
        ['text' => 'Leave approved', 'shape' => 'terminal', 'color' => 'success', 'next' => []],
        ['text' => 'Change the dates', 'shape' => 'box', 'color' => 'warning', 'next' => [2 => null]],
    ];

    public function show(Request $request): View
    {
        if (!FlowStep::query()->exists()) {
            $this->sample();
        }

        return view('caelrik.diagram', [
            'diagram' => $this->diagram(),
            'notification' => Notification::make('flash')->fromFlash($request->session()->only(['error'])),
        ]);
    }

    public function create(Request $request): RedirectResponse|JsonResponse
    {
        return $this->change($request, function () use ($request): void {
            // Checked against the saved steps: text, shape, color, and steps of this flow.
            $new = $this->diagram()->newStep($request->all());

            DB::transaction(static function () use ($new): void {
                $step = FlowStep::query()->create([
                    'text' => $new->text, 'shape' => $new->shape, 'color' => $new->color, 'next' => $new->next,
                ]);
                // The arrow from the step it comes after.
                if ($new->after !== null) {
                    $after = FlowStep::query()->findOrFail((int) $new->after);
                    $after->update(['next' => $after->next + [$step->id => $new->afterLabel]]);
                }
            });
        });
    }

    public function update(Request $request, FlowStep $step): RedirectResponse|JsonResponse
    {
        return $this->change($request, function () use ($request, $step): void {
            // The steps it leads to are all in the form: an unchecked step loses its arrow.
            $change = $this->diagram()->stepChange($request->all(), (string) $step->id);

            $step->update([
                'text' => $change->text, 'shape' => $change->shape, 'color' => $change->color, 'next' => $change->next,
            ]);
        });
    }

    public function destroy(Request $request, FlowStep $step): RedirectResponse|JsonResponse
    {
        return $this->change($request, static function () use ($step): void {
            // The step, and every arrow that leads to it.
            DB::transaction(static function () use ($step): void {
                $step->delete();
                foreach (FlowStep::query()->get() as $other) {
                    if (array_key_exists($step->id, $other->next)) {
                        $other->update(['next' => array_diff_key($other->next, [$step->id => null])]);
                    }
                }
            });
        });
    }

    public function reset(): RedirectResponse
    {
        $this->sample();

        return redirect()->route('caelrik.diagram', status: 303);
    }

    /**
     * Saves a change, then back to the page. A refused change answers the script with a 422 and
     * its message (the form stays open), and a page sent without JavaScript with a flash message.
     *
     * @param Closure(): void $save
     */
    private function change(Request $request, Closure $save): RedirectResponse|JsonResponse
    {
        try {
            $save();
        } catch (InvalidStepChange $error) {
            if ($request->ajax()) {
                return response()->json($error->toArray(), 422);
            }

            return redirect()->route('caelrik.diagram', status: 303)->with('error', $error->getMessage());
        }

        return redirect()->route('caelrik.diagram', status: 303);
    }

    private function diagram(): Diagram
    {
        $steps = route('caelrik.diagram.create');

        return Diagram::make('leave')
            ->label('Leave request')
            ->fromRows(FlowStep::query()->orderBy('id')->get(['id', 'text', 'shape', 'color', 'next']))
            ->createUrl($steps)
            ->updateUrl($steps . '/{id}')
            ->deleteUrl($steps . '/{id}')
            ->csrf(csrf_token());
    }

    /**
     * The sample flow, from the start: SAMPLE's arrows lead to its own steps, numbered from 1.
     */
    private function sample(): void
    {
        DB::transaction(static function (): void {
            FlowStep::query()->delete();
            $ids = [];
            foreach (self::SAMPLE as $index => $row) {
                $ids[$index + 1] = FlowStep::query()->create(['next' => []] + $row)->id;
            }
            foreach (self::SAMPLE as $index => $row) {
                $next = [];
                foreach ($row['next'] as $to => $label) {
                    $next[$ids[$to]] = $label;
                }
                FlowStep::query()->whereKey($ids[$index + 1])->update(['next' => json_encode((object) $next)]);
            }
        });
    }
}
