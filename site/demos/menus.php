<?php

use Caelrik\Ui\Components\Action;
use Caelrik\Ui\Components\MenuButton;
use Caelrik\Ui\Components\SplitButton;
use Caelrik\Ui\Components\Toolbar;

// The demo answers requests in the browser: nothing is saved.
return Toolbar::make('member-tools')
    ->label('Member')
    ->add(Action::link('edit', 'Edit', '#edit')->variant('primary')->solid()->icon('pencil'))
    ->separator()
    ->add(
        MenuButton::make('export')->label('Export')->icon('download')
            ->link('CSV', '#csv', icon: 'filetype-csv')
            ->link('Excel', '#excel', icon: 'filetype-xlsx')
            ->link('PDF (coming soon)', '#pdf', disabled: true, icon: 'filetype-pdf')
            ->divider()
            ->action(Action::request('email', 'E-mail me the list', '/demo-api/members/email')->icon('envelope')),
        SplitButton::make('save')
            ->main(Action::request('save', 'Save', '/demo-api/members/42')->icon('floppy'))
            ->link('Save as draft', '#draft', icon: 'file-earmark')
            ->action(Action::request('archive', 'Save and archive', '/demo-api/members/42/archive')
                ->confirm('Archive this member?')),
    );
