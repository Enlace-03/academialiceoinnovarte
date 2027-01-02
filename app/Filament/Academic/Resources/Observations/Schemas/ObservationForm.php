<?php

namespace App\Filament\Academic\Resources\Observations\Schemas;

use App\Models\User;
use App\Modules\Project\Models\Project;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;

class ObservationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')
                ->label('Estudiante')
                ->options(fn (?string $state) => User::query()->role('student')
                    ->where(fn ($query) => $query->active()->orWhere('id', $state))
                    ->pluck('name', 'id'))
                ->required()
                ->searchable(),

            Select::make('project_id')
                ->label('Proyecto (opcional)')
                ->options(fn () => Project::query()->pluck('title', 'id'))
                ->searchable(),

            Textarea::make('content')
                ->label('Observación')
                ->required()
                ->rows(4)
                ->columnSpanFull(),

            Placeholder::make('internal_note')
                ->hiddenLabel()
                ->content('Nota interna: no la ven el estudiante ni su acudiente. Para escribirles, usa la Agenda estudiantil.')
                ->columnSpanFull(),
        ]);
    }
}
