<?php

namespace Sario\CrudDataTable\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class Filter
{
    protected ?Closure $queryCallback = null;

    protected ?string $dbColumn = null;

    protected mixed $defaultValue = '';

    /**
     * @param  array<string, string>  $options
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $type = 'select',
        public array $options = [],
        public ?string $placeholder = null,
    ) {}

    /**
     * @param  array<string, string>  $options
     */
    public static function select(string $key, string $label, array $options): self
    {
        return new self(key: $key, label: $label, type: 'select', options: $options);
    }

    public static function boolean(
        string $key,
        string $label,
        string $trueLabel = 'Active',
        string $falseLabel = 'Inactive',
    ): self {
        return new self(
            key: $key,
            label: $label,
            type: 'select',
            options: [
                '1' => $trueLabel,
                '0' => $falseLabel,
            ],
        );
    }

    public static function text(string $key, string $label, ?string $placeholder = null): self
    {
        return new self(key: $key, label: $label, type: 'text', placeholder: $placeholder ?? $label);
    }

    public static function date(string $key, string $label): self
    {
        return new self(key: $key, label: $label, type: 'date');
    }

    public static function dateRange(string $key, string $label): self
    {
        return new self(key: $key, label: $label, type: 'date_range');
    }

    public function column(string $dbColumn): self
    {
        $this->dbColumn = $dbColumn;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->defaultValue = $value;

        return $this;
    }

    public function query(Closure $callback): self
    {
        $this->queryCallback = $callback;

        return $this;
    }

    public function apply(Builder $builder, Request $request): void
    {
        $targetColumn = $this->dbColumn ?? $this->key;

        if ($this->type === 'date_range') {
            $from = $request->string("filter_{$this->key}_from")->trim()->toString();
            $to = $request->string("filter_{$this->key}_to")->trim()->toString();

            if ($from === '' && $to === '') {
                return;
            }

            if ($this->queryCallback !== null) {
                ($this->queryCallback)($builder, ['from' => $from, 'to' => $to], $request);

                return;
            }

            if ($from !== '') {
                $builder->whereDate($targetColumn, '>=', $from);
            }
            if ($to !== '') {
                $builder->whereDate($targetColumn, '<=', $to);
            }

            return;
        }

        $paramName = "filter_{$this->key}";
        if (! $request->filled($paramName)) {
            return;
        }

        $value = trim((string) $request->input($paramName));
        if ($value === '') {
            return;
        }

        if ($this->queryCallback !== null) {
            ($this->queryCallback)($builder, $value, $request);

            return;
        }

        if ($this->type === 'date') {
            $builder->whereDate($targetColumn, '=', $value);
        } elseif ($this->type === 'text') {
            $builder->where($targetColumn, 'like', "%{$value}%");
        } else {
            $builder->where($targetColumn, '=', $value);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'options' => $this->options,
            'placeholder' => $this->placeholder,
            'default' => $this->defaultValue,
        ];
    }
}
