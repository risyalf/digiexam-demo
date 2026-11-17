<?php

namespace App\Filament\Resources\UserTopics;

use App\Enum\Menu;
use App\Filament\Resources\UserTopics\Pages\ManageUserTopics;
use App\Models\Module;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserTopic;
use BackedEnum;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\FiltersResetActionPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class UserTopicResource extends Resource
{
    protected static ?string $model = UserTopic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserPlus;

    protected static string|UnitEnum|null $navigationGroup = Menu::DATA_GURU->value;

    protected static ?string $pluralLabel = "Data Guru";

    protected static ?string $navigationLabel = "Data Guru";

    protected static ?string $recordTitleAttribute = 'Data Guru';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Nama')
                    ->searchable()
                    ->options(
                        User::role('guru')
                            ->pluck('name', 'id')
                    )
                    ->required(),
                Select::make('module_id')
                    ->label('Modul')
                    ->searchable()
                    ->options(
                        Module::query()
                            ->pluck('name', 'id')
                    ),
                Select::make('topic_id')
                    ->label('Topik')
                    ->searchable()
                    ->multiple()
                    ->options(
                        fn($get) =>
                        Topic::query()
                            ->when($get('module_id'), fn($q) => $q->where('module_id', $get('module_id')))
                            ->with('module')
                            ->pluck('name', 'id')
                    )
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('NAMA'),
                TextColumn::make('topic.module.name')
                    ->label('MODUL'),
                TextColumn::make('topic.name')
                    ->label('TOPIC'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('NAMA')
                    ->searchable()
                    ->options(
                        User::query()
                            ->pluck('name', 'id')
                    ),
                Filter::make('topic')
                    ->schema([
                        Select::make('module_id')
                            ->label('MODUL')
                            ->options(Module::query()->pluck('name', 'id'))
                            ->live(),

                        Select::make('topic_id')
                            ->label('TOPIC')
                            ->searchable()
                            ->options(
                                fn(Get $get) =>
                                Topic::query()
                                    ->when(
                                        $get('module_id'),
                                        fn($q, $id) => $q->where('module_id', $id)
                                    )
                                    ->pluck('name', 'id')
                            ),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query
                            ->when(
                                $data['module_id'] ?? null,
                                fn($q, $id) => $q->whereHas(
                                    'topic',
                                    fn($topic) => $topic->where('module_id', $id)
                                )
                            )
                            ->when(
                                $data['topic_id'] ?? null,
                                fn($q, $id) => $q->where('topic_id', $id)
                            );
                    })
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencil)
                    ->schema([
                        Select::make('user_id')
                            ->label('Nama')
                            ->searchable()
                            ->options(
                                User::role('guru')
                                    ->pluck('name', 'id')
                            )
                            ->default(fn($record) => $record->user_id)
                            ->required(),
                        Select::make('topic_id')
                            ->label('Topik')
                            ->searchable()
                            ->options(
                                Topic::query()
                                    ->with('module')
                                    ->get()
                                    ->mapWithKeys(fn($topic) => [
                                        $topic->id => "{$topic->module->name} - {$topic->name}"
                                    ])
                            )
                            ->default(fn($record) => $record->topic_id)
                            ->required(),
                    ])
                    ->action(function ($data, $record) {
                        try {
                            $userId = $data['user_id'];
                            $topicId = $data['topic_id'];

                            $exists = UserTopic::query()
                                ->where([
                                    'user_id' => $userId,
                                    'topic_id' => $topicId
                                ])
                                ->exists();

                            if ($exists) {
                                $user = User::find($userId);
                                throw new Exception("AKSES SUDAH ADA UNTUK USER {$user->name}");
                            }

                            UserTopic::where('id', $record->id)
                                ->update([
                                    'topic_id' => $topicId
                                ]);

                            Notification::make()
                                ->success()
                                ->title('SUKSES MEMBUAT AKSES GURU')
                                ->send();
                        } catch (\Throwable $th) {
                            Notification::make()
                                ->danger()
                                ->title('ERROR')
                                ->body($th->getMessage());
                        }
                    }),
                DeleteAction::make(),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->recordActionsColumnLabel("ACTION")
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUserTopics::route('/'),
        ];
    }
}
