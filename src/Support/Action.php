<?php

namespace Sario\CrudDataTable\Support;

use Illuminate\Contracts\Support\Htmlable;
use Stringable;

class Action implements Htmlable, Stringable
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $type,
        public string $label,
        public string $url,
        public string $color = 'secondary',
        public ?string $icon = null,
        public ?string $heading = null,
        public string $width = 'md',
        public string $intent = 'view',
        public int|string|null $record = null,
        public ?string $table = null,
        public ?string $confirmMessage = null,
        public ?string $confirmHeading = null,
        public bool $requiresConfirmation = false,
        public bool $allowForceDelete = false,
        public bool $preserveScroll = true,
        public string $method = 'POST',
        public ?string $submitLabel = null,
        public array $data = [],
        public ?string $tooltip = null,
    ) {}

    public static function create(
        string $url,
        string $label = 'Create',
        ?string $heading = null,
        string $width = 'md',
    ): self {
        return new self(
            type: 'modal',
            label: $label,
            url: $url,
            color: 'primary',
            icon: 'plus',
            heading: $heading ?? $label,
            width: $width,
            intent: 'create',
            submitLabel: $label,
        );
    }

    public static function edit(
        string $url,
        string $label = 'Edit',
        ?string $heading = null,
        int|string|null $record = null,
        string $width = 'md',
    ): self {
        return new self(
            type: 'modal',
            label: $label,
            url: $url,
            color: 'secondary',
            icon: 'edit',
            heading: $heading ?? 'Edit Record',
            width: $width,
            intent: 'edit',
            record: $record,
            submitLabel: 'Save Changes',
        );
    }

    public static function view(
        string $url,
        string $label = 'View',
        ?string $heading = null,
        string $width = 'md',
    ): self {
        return new self(
            type: 'modal',
            label: $label,
            url: $url,
            color: 'ghost',
            icon: 'eye',
            heading: $heading ?? 'Details',
            width: $width,
            intent: 'view',
        );
    }

    public static function modal(
        string $url,
        string $label,
        ?string $heading = null,
        string $width = 'md',
    ): self {
        return new self(
            type: 'modal',
            label: $label,
            url: $url,
            color: 'secondary',
            heading: $heading ?? $label,
            width: $width,
            intent: 'custom',
        );
    }

    public static function execute(
        string $url,
        string $label,
        string $method = 'POST',
    ): self {
        return new self(
            type: 'execute',
            label: $label,
            url: $url,
            color: 'secondary',
            method: strtoupper($method),
        );
    }

    public static function delete(
        string $url,
        string $label = 'Delete',
        ?string $confirmMessage = null,
    ): self {
        return new self(
            type: 'delete',
            label: $label,
            url: $url,
            color: 'danger',
            icon: 'trash',
            confirmMessage: $confirmMessage,
            requiresConfirmation: true,
            method: 'DELETE',
        );
    }

    public static function link(
        string $url,
        string $label = 'Open',
        bool $preserveScroll = true,
    ): self {
        return new self(
            type: 'link',
            label: $label,
            url: $url,
            color: 'ghost',
            icon: 'external',
            preserveScroll: $preserveScroll,
        );
    }

    public static function bulk(
        string $url,
        string $label,
        string $method = 'POST',
        string $color = 'secondary',
    ): self {
        return new self(
            type: 'bulk',
            label: $label,
            url: $url,
            color: $color,
            confirmMessage: "Apply '{$label}' to selected records?",
            requiresConfirmation: true,
            method: strtoupper($method),
        );
    }

    public static function bulkDelete(
        string $url,
        string $label = 'Delete Selected',
    ): self {
        return self::bulk(url: $url, label: $label, method: 'DELETE', color: 'danger')
            ->icon('trash')
            ->confirm('Permanently delete the selected records?');
    }

    public function heading(string $heading): self
    {
        $this->heading = $heading;

        return $this;
    }

    public function width(string $width): self
    {
        $this->width = $width;

        return $this;
    }

    public function color(string $color): self
    {
        $this->color = $color;

        return $this;
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function forTable(string $tableId): self
    {
        $this->table = $tableId;

        return $this;
    }

    public function confirm(?string $message = null, ?string $heading = null): self
    {
        $this->requiresConfirmation = true;
        if ($message !== null) {
            $this->confirmMessage = $message;
        }
        if ($heading !== null) {
            $this->confirmHeading = $heading;
        }

        return $this;
    }

    public function withoutConfirmation(): self
    {
        $this->requiresConfirmation = false;

        return $this;
    }

    public function allowForceDelete(bool $allow = true): self
    {
        $this->allowForceDelete = $allow;

        return $this;
    }

    public function preserveScroll(bool $preserve = true): self
    {
        $this->preserveScroll = $preserve;

        return $this;
    }

    public function method(string $method): self
    {
        $this->method = strtoupper($method);

        return $this;
    }

    public function submitLabel(string $label): self
    {
        $this->submitLabel = $label;

        return $this;
    }

    public function tooltip(string $tooltip): self
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function data(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'label' => $this->label,
            'url' => $this->url,
            'color' => $this->color,
            'icon' => $this->icon,
            'heading' => $this->heading,
            'width' => $this->width,
            'intent' => $this->intent,
            'record' => $this->record,
            'table' => $this->table,
            'confirmMessage' => $this->confirmMessage,
            'confirmHeading' => $this->confirmHeading,
            'requiresConfirmation' => $this->requiresConfirmation,
            'allowForceDelete' => $this->allowForceDelete,
            'preserveScroll' => $this->preserveScroll,
            'method' => $this->method,
            'submitLabel' => $this->submitLabel,
            'data' => $this->data,
            'tooltip' => $this->tooltip,
        ];
    }

    public function toHtml(): string
    {
        $configJson = htmlspecialchars((string) json_encode($this->toArray(), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $escapedLabel = htmlspecialchars($this->label, ENT_QUOTES, 'UTF-8');
        $titleAttr = $this->tooltip !== null
            ? ' title="'.htmlspecialchars($this->tooltip, ENT_QUOTES, 'UTF-8').'"'
            : '';
        $iconSvg = self::renderIcon($this->icon);

        return "<button type=\"button\" class=\"cdt-btn cdt-btn-sm cdt-btn-{$this->color}\" data-cdt-trigger=\"{$this->type}\" data-cdt-options=\"{$configJson}\"{$titleAttr}>{$iconSvg}<span>{$escapedLabel}</span></button>";
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }

    protected static function renderIcon(?string $name): string
    {
        return match ($name) {
            'plus' => '<svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M10 4v12m-6-6h12"/></svg>',
            'edit' => '<svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.586 3.586a2 2 0 112.828 2.828l-8.5 8.5L4 16l1.086-3.914 8.5-8.5z"/></svg>',
            'eye' => '<svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 10C3.732 6.943 6.523 5 10 5c3.478 0 6.268 1.943 7.542 5-1.274 3.057-4.064 5-7.542 5-3.477 0-6.268-1.943-7.542-5z"/><circle cx="10" cy="10" r="2.5"/></svg>',
            'trash' => '<svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l.8 10.2a1.5 1.5 0 001.5 1.3h3.4a1.5 1.5 0 001.5-1.3L14 6M4 6h12M8 6V4.5A1.5 1.5 0 019.5 3h1A1.5 1.5 0 0112 4.5V6"/></svg>',
            'external' => '<svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4h5v5m0-5l-7 7M8 6H5.5A1.5 1.5 0 004 7.5v7A1.5 1.5 0 005.5 16h7a1.5 1.5 0 001.5-1.5V12"/></svg>',
            default => '',
        };
    }
}
