<?php

namespace Sario\CrudDataTable\Support;

class Column
{
    public function __construct(
        public string $data,
        public string $title,
        public ?string $name = null,
        public string $type = 'data',
        public bool $orderable = true,
        public bool $searchable = true,
        public bool $visible = true,
        public bool $exportable = true,
        public bool $pinnedRight = false,
        public string $align = 'left',
        public ?string $width = null,
        public string $className = '',
    ) {
        $this->name = $name ?? $data;
    }

    public static function make(string $data, string $title, ?string $name = null): self
    {
        return new self(data: $data, title: $title, name: $name);
    }

    public static function index(string $title = '#'): self
    {
        return new self(
            data: 'DT_RowIndex',
            title: $title,
            name: 'DT_RowIndex',
            type: 'index',
            orderable: false,
            searchable: false,
            exportable: true,
            align: 'center',
            width: '56px',
        );
    }

    public static function checkbox(string $data = '_select'): self
    {
        return new self(
            data: $data,
            title: '',
            name: $data,
            type: 'checkbox',
            orderable: false,
            searchable: false,
            exportable: false,
            align: 'center',
            width: '44px',
        );
    }

    public static function computed(string $data, string $title): self
    {
        return new self(
            data: $data,
            title: $title,
            name: $data,
            type: 'computed',
            orderable: false,
            searchable: false,
        );
    }

    public static function actions(string $title = 'Actions'): self
    {
        return new self(
            data: 'actions',
            title: $title,
            name: 'actions',
            type: 'actions',
            orderable: false,
            searchable: false,
            exportable: false,
            pinnedRight: (bool) config('crud-datatable.sticky_actions', true),
            align: 'right',
        );
    }

    public function sortable(bool $sortable = true): self
    {
        $this->orderable = $sortable;

        return $this;
    }

    public function searchable(bool $searchable = true): self
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function hidden(bool $hidden = true): self
    {
        $this->visible = ! $hidden;

        return $this;
    }

    public function exportable(bool $exportable = true): self
    {
        $this->exportable = $exportable;

        return $this;
    }

    public function pinRight(bool $pinned = true): self
    {
        $this->pinnedRight = $pinned;

        return $this;
    }

    public function align(string $align): self
    {
        $this->align = $align;

        return $this;
    }

    public function width(string $width): self
    {
        $this->width = $width;

        return $this;
    }

    public function className(string $className): self
    {
        $this->className = trim($this->className.' '.$className);

        return $this;
    }

    public function mono(): self
    {
        return $this->className('cdt-mono');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'data' => $this->data,
            'name' => $this->name ?? $this->data,
            'title' => $this->title,
            'type' => $this->type,
            'orderable' => $this->orderable,
            'searchable' => $this->searchable,
            'visible' => $this->visible,
            'exportable' => $this->exportable,
            'pinnedRight' => $this->pinnedRight,
            'align' => $this->align,
            'width' => $this->width,
            'className' => $this->className,
        ];
    }
}
