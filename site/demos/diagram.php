<?php

use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Support\Html;

return [
    Html::raw('<div class="row g-4"><div class="col-md-6">'),
    Diagram::make('signup')->label('Sign-up')
        ->node('visit', 'Visit the site', 'terminal')
        ->node('form', 'Fill in the sign-up form')
        ->node('valid', 'Is the form valid?', 'decision')
        ->node('mail', 'Send a confirmation e-mail', color: 'info')
        ->node('done', 'Account created', 'terminal', 'success')
        ->edge('visit', 'form')
        ->edge('form', 'valid')
        ->edge('valid', 'mail', 'Yes')
        ->edge('valid', 'form', 'No')
        ->edge('mail', 'done'),
    Html::raw('</div><div class="col-md-6">'),
    Diagram::make('order')->label('An order, from left to right')->direction('right')
        ->node('stock', 'In stock?', 'decision')
        ->node('wait', 'Order from the supplier', color: 'warning')
        ->node('ship', 'Ship it', 'terminal', 'success')
        ->edge('stock', 'ship', 'Yes')
        ->edge('stock', 'wait', 'No')
        ->edge('wait', 'ship'),
    Html::raw('</div><div class="col-12">'),
    // From rows, as from a database; its state comes from an endpoint every few seconds.
    Diagram::make('delivery')->label('Order 12, followed live')->direction('right')
        ->fromRows([
            ['id' => 'paid', 'text' => 'Order paid', 'shape' => 'terminal', 'next' => 'stock'],
            [
                'id' => 'stock', 'text' => 'In stock?', 'shape' => 'decision',
                'next' => ['pack' => 'Yes', 'wait' => 'No'],
            ],
            ['id' => 'wait', 'text' => 'Order from the supplier', 'color' => 'warning', 'next' => 'pack'],
            ['id' => 'pack', 'text' => 'Pack it', 'next' => 'ship'],
            ['id' => 'ship', 'text' => 'Ship it', 'next' => 'end'],
            ['id' => 'end', 'text' => 'Delivered', 'shape' => 'terminal', 'color' => 'success'],
        ])
        ->state('stock', ['paid'])
        ->url('demo-api/diagram/delivery')->refresh(2)
        ->selectable(),
    Html::raw('<p id="delivery-chosen" class="small text-body-secondary" aria-live="polite">'
        . 'Click a step, or choose it in Steps as text.</p>'
        . '<script>document.addEventListener("caelrik:select", function (event) {'
        . ' document.getElementById("delivery-chosen").textContent = "Chosen: " + event.detail.text;'
        . ' });</script>'),
    Html::raw('</div></div>'),
];
