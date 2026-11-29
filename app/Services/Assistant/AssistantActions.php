<?php

namespace App\Services\Assistant;

use App\Http\Requests\Schedule\StoreScheduleItemRequest;
use App\Http\Requests\Todo\StoreTodoRequest;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * The suggestions the model may make (design section 5). Each one is checked with the same
 * form request as the endpoint that later saves it, so nothing invalid reaches the app.
 */
class AssistantActions
{
    public const MAX_ACTIONS = 3;

    public const MAX_SUBTASKS = 8;

    private const TODO_FIELDS = ['title', 'due_date', 'category', 'priority', 'repeat_rule'];

    private const SCHEDULE_FIELDS = ['title', 'start_time', 'end_time', 'days', 'category'];

    /**
     * Function declarations in JSON Schema, for the provider.
     *
     * @return list<array{name: string, description: string, parameters: array<string, mixed>}>
     */
    public function definitions(): array
    {
        $category = ['type' => 'string', 'enum' => Todo::CATEGORIES];
        $weekdays = ['type' => 'array', 'description' => '0 = Monday ... 6 = Sunday.', 'items' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 6]];

        return [
            [
                'name' => 'create_todo',
                'description' => 'Suggest a new to-do. The user taps Add to save it.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Up to 200 characters.'],
                        'due_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD. Leave out for no date.'],
                        'category' => $category,
                        'priority' => ['type' => 'string', 'enum' => Todo::PRIORITIES],
                        'repeat_rule' => [
                            'type' => 'object',
                            'description' => 'Only when the user asks for a repeat. Needs due_date.',
                            'properties' => [
                                'type' => ['type' => 'string', 'enum' => [Todo::REPEAT_DAILY, Todo::REPEAT_WEEKLY]],
                                'days' => [...$weekdays, 'description' => 'Weekly only. '.$weekdays['description']],
                            ],
                            'required' => ['type'],
                        ],
                    ],
                    'required' => ['title'],
                ],
            ],
            [
                'name' => 'add_subtasks',
                'description' => 'Suggest subtasks for one of the user\'s to-dos from the context.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'parent_id' => ['type' => 'string', 'description' => 'The id of a to-do in todos_today.'],
                        'titles' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => self::MAX_SUBTASKS],
                    ],
                    'required' => ['parent_id', 'titles'],
                ],
            ],
            [
                'name' => 'create_schedule_item',
                'description' => 'Suggest a block in the weekly schedule. The user taps Add to save it.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Up to 200 characters.'],
                        'start_time' => ['type' => 'string', 'description' => 'HH:MM, 24 hours.'],
                        'end_time' => ['type' => 'string', 'description' => 'HH:MM, 24 hours, after start_time.'],
                        'days' => [...$weekdays, 'description' => 'Days it repeats on. '.$weekdays['description']],
                        'category' => $category,
                    ],
                    'required' => ['title', 'start_time', 'end_time', 'days'],
                ],
            ],
            [
                'name' => 'open_feedback',
                'description' => 'Offer the Send feedback form for bugs, account problems, feature requests or questions you cannot answer.',
                'parameters' => ['type' => 'object', 'properties' => []],
            ],
        ];
    }

    /**
     * Turns the model's calls into checked actions. Unknown, invalid or foreign ones are dropped.
     *
     * @param  list<array{name: string, args: array<string, mixed>}>  $calls
     * @return list<array<string, mixed>>
     */
    public function fromCalls(User $user, array $calls): array
    {
        $actions = [];

        foreach ($calls as $call) {
            $action = match ($call['name']) {
                'create_todo' => $this->createTodo($user, $call['args']),
                'add_subtasks' => $this->addSubtasks($user, $call['args']),
                'create_schedule_item' => $this->createScheduleItem($user, $call['args']),
                'open_feedback' => ['type' => 'open_feedback'],
                default => null,
            };

            if ($action !== null && ! in_array($action, $actions, true)) {
                $actions[] = $action;
            }
        }

        return array_slice($actions, 0, self::MAX_ACTIONS);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|null
     */
    private function createTodo(User $user, array $args): ?array
    {
        $todo = $this->validated(StoreTodoRequest::class, $user, Arr::only($args, self::TODO_FIELDS));
        if ($todo === null) {
            return null;
        }
        if (isset($todo['repeat_rule']['days'])) {
            $todo['repeat_rule']['days'] = self::weekdays($todo['repeat_rule']['days']);
        }

        return ['type' => 'create_todo', 'todo' => $todo];
    }

    /**
     * Keeps the valid titles; a parent that is not one of the user's top-level to-dos drops the action.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|null
     */
    private function addSubtasks(User $user, array $args): ?array
    {
        $parentId = $args['parent_id'] ?? null;
        // Without a parent the store rules would accept a top-level to-do instead.
        if (! is_string($parentId) || $parentId === '') {
            return null;
        }
        $titles = is_array($args['titles'] ?? null) ? array_slice($args['titles'], 0, self::MAX_SUBTASKS) : [];

        $valid = [];
        foreach ($titles as $title) {
            $subtask = $this->validated(StoreTodoRequest::class, $user, ['title' => $title, 'parent_id' => $parentId]);
            if ($subtask !== null) {
                $valid[] = $subtask['title'];
            }
        }

        return $valid === [] ? null : ['type' => 'add_subtasks', 'parent_id' => $parentId, 'titles' => $valid];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|null
     */
    private function createScheduleItem(User $user, array $args): ?array
    {
        $item = $this->validated(StoreScheduleItemRequest::class, $user, Arr::only($args, self::SCHEDULE_FIELDS));
        if ($item === null) {
            return null;
        }
        $item['days'] = self::weekdays($item['days']);

        return ['type' => 'create_schedule_item', 'item' => $item];
    }

    /**
     * Runs a store form request against the input as if the app had sent it.
     *
     * @param  class-string<FormRequest>  $requestClass
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>|null the validated fields, or null when the request would fail
     */
    private function validated(string $requestClass, User $user, array $input): ?array
    {
        $request = $requestClass::create('/', 'POST', $input);
        $request->setContainer(app())->setRedirector(app(Redirector::class));
        $request->setUserResolver(fn () => $user);

        try {
            $request->validateResolved();
        } catch (ValidationException|ModelNotFoundException) {
            return null;
        }

        return $request->validated();
    }

    /**
     * JSON numbers from the model may arrive as floats (1.0); the API stores integers.
     *
     * @param  array<int, int|float|string>  $days
     * @return list<int>
     */
    private static function weekdays(array $days): array
    {
        return array_values(array_map('intval', $days));
    }
}
