<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\FlowStep;
use App\Repository\FlowStepRepository;
use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Components\Notification;
use Caelrik\Ui\Data\InvalidStepChange;
use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Editable diagram example: people add, change, link and delete the steps of a flow.
 *
 * The forms post with _method (PATCH, DELETE) and the CSRF token in _token; the diagram's
 * script sends the same forms. Every change redirects back to the page (303), which draws the
 * diagram again; the script puts it in place. Add authorization (voters, #[IsGranted]) to these
 * routes in a real application.
 */
#[Route('/caelrik/diagram', name: 'caelrik_diagram')]
final class CaelrikDiagramController extends AbstractController
{
    private const CSRF_ID = 'caelrik_diagram';
    private const SAMPLE = [
        ['Submit a leave request', 'terminal', null, [2 => null]],
        ['Does the manager approve?', 'decision', null, [3 => 'Yes', 4 => 'No']],
        ['Leave approved', 'terminal', 'success', []],
        ['Change the dates', 'box', 'warning', [2 => null]],
    ];

    public function __construct(
        private readonly FlowStepRepository $steps,
        private readonly EntityManagerInterface $em,
        private readonly CsrfTokenManagerInterface $csrf,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function show(Request $request): Response
    {
        if ($this->steps->count([]) === 0) {
            $this->sample();
        }

        return $this->render('caelrik/diagram.html.twig', [
            'diagram' => $this->diagram(),
            'notification' => Notification::make('flash')->fromFlash($request->getSession()->getFlashBag()->all()),
        ]);
    }

    #[Route('/steps', name: '_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        return $this->change($request, function () use ($request): void {
            // Checked against the saved steps: text, shape, color, and steps of this flow.
            $new = $this->diagram()->newStep($request->request->all());

            $step = new FlowStep($new->text, $new->shape, $new->color, $new->next);
            $this->em->persist($step);
            $this->em->flush();
            // The arrow from the step it comes after.
            if ($new->after !== null) {
                $this->steps->find((int) $new->after)?->leadTo((int) $step->getId(), $new->afterLabel);
            }
        });
    }

    /**
     * One route for both: the forms post _method PATCH (change) or DELETE.
     */
    #[Route('/steps/{id}', name: '_step', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function step(Request $request, int $id): Response
    {
        $step = $this->steps->find($id) ?? throw $this->createNotFoundException('Unknown step.');

        if ($request->request->get('_method') === 'DELETE') {
            return $this->change($request, function () use ($step, $id): void {
                // The step, and every arrow that leads to it.
                $this->em->remove($step);
                foreach ($this->steps->findAll() as $other) {
                    $other->forget($id);
                }
            });
        }

        return $this->change($request, function () use ($request, $step, $id): void {
            // The steps it leads to are all in the form: an unchecked step loses its arrow.
            $change = $this->diagram()->stepChange($request->request->all(), (string) $id);
            $step->change($change->text, $change->shape, $change->color, $change->next);
        });
    }

    #[Route('/reset', name: '_reset', methods: ['POST'])]
    public function reset(Request $request): Response
    {
        return $this->change($request, fn () => $this->sample());
    }

    /**
     * Checks the token, saves a change, then back to the page. A refused change answers the
     * script with a 422 and its message (the form stays open), and a page sent without
     * JavaScript with a flash message.
     *
     * @param Closure(): void $save
     */
    private function change(Request $request, Closure $save): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'))) {
            return new Response('Invalid CSRF token.', Response::HTTP_FORBIDDEN);
        }

        try {
            $save();
            $this->em->flush();
        } catch (InvalidStepChange $error) {
            if ($request->isXmlHttpRequest()) {
                return $this->json($error->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $this->addFlash('error', $error->getMessage());
        }

        return $this->redirectToRoute('caelrik_diagram', status: Response::HTTP_SEE_OTHER);
    }

    private function diagram(): Diagram
    {
        $steps = $this->generateUrl('caelrik_diagram_create');

        return Diagram::make('leave')
            ->label('Leave request')
            ->fromRows(array_map(
                static fn (FlowStep $step): array => $step->toRow(),
                $this->steps->findBy([], ['id' => 'ASC']),
            ))
            ->createUrl($steps)
            ->updateUrl($steps . '/{id}')
            ->deleteUrl($steps . '/{id}')
            ->csrf($this->csrf->getToken(self::CSRF_ID)->getValue());
    }

    /**
     * The sample flow, from the start: SAMPLE's arrows lead to its own steps, numbered from 1.
     */
    private function sample(): void
    {
        foreach ($this->steps->findAll() as $step) {
            $this->em->remove($step);
        }
        $this->em->flush();

        $created = [];
        foreach (self::SAMPLE as $index => [$text, $shape, $color]) {
            $created[$index + 1] = new FlowStep($text, $shape, $color);
            $this->em->persist($created[$index + 1]);
        }
        $this->em->flush();
        foreach (self::SAMPLE as $index => [, , , $next]) {
            foreach ($next as $to => $label) {
                $created[$index + 1]->leadTo((int) $created[$to]->getId(), $label);
            }
        }
        $this->em->flush();
    }
}
