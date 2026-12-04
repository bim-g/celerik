<?php

/**
 * Diagrams built from data, shared by diagram-page.php and the endpoints in server.php.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Diagram;

/**
 * An order's steps, as rows from a database: on the page it follows /diagram/order.json.
 */
function orderDiagram(): Diagram
{
    return Diagram::make('live')->label('Order 12')->direction('right')
        ->fromRows([
            ['id' => 'paid', 'text' => 'Order paid', 'shape' => 'terminal', 'next' => 'stock', 'link' => '/orders/12'],
            ['id' => 'stock', 'text' => 'In stock?', 'shape' => 'decision', 'next' => ['ship' => 'Yes', 'wait' => 'No']],
            ['id' => 'wait', 'text' => 'Order from the supplier', 'color' => 'warning', 'next' => 'ship'],
            ['id' => 'ship', 'text' => 'Ship it', 'next' => 'end'],
            ['id' => 'end', 'text' => 'Delivered', 'shape' => 'terminal', 'color' => 'success'],
        ], url: 'link')
        ->state('stock', ['paid'])
        ->selectable();
}

/**
 * A flow whose endpoint answers it drawn again: with returns, a step more.
 */
function returnsDiagram(bool $withReturns): Diagram
{
    $diagram = Diagram::make('returns')->label($withReturns ? 'Delivery, with returns' : 'Delivery')
        ->node('ship', 'Ship it', 'terminal')
        ->node('end', 'Delivered', 'terminal', 'success')
        ->edge('ship', 'end');
    if ($withReturns) {
        $diagram->node('back', 'Returned', color: 'danger')->edge('end', 'back', 'Return');
    }

    return $diagram->url('/diagram/returns.html');
}
