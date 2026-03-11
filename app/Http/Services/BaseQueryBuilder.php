<?php

namespace App\Http\Services;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BaseQueryBuilder
{
    protected Builder $query;

    protected Request $request;

    public function __construct(Builder $query, ?Request $request = null)
    {
        $this->query = $query;
        $this->request = $request ?? request();
    }

    public static function for(Builder $query, ?Request $request = null): static
    {
        return new static($query, $request);
    }

    public function getQuery(): Builder
    {
        return $this->query;
    }

    public function validateQueryParameters(
        array $allowedFilters = [],
        array $allowedSorts = [],
        array $allowedIncludes = [],
        array $allowedFields = [],
        int $maxPerPage = 100
    ): static {
        $sortPrefixes = [];
        foreach ($allowedSorts as $sort) {
            $sortPrefixes[] = $sort;
            $sortPrefixes[] = '-' . $sort;
        }

        $rules = [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:' . $maxPerPage],
            'search' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', 'string', Rule::in($sortPrefixes)],
            'include' => ['nullable', 'string'],
            'fields' => ['nullable', 'array'],
            'filter' => ['nullable', 'array'],
        ];

        $validator = Validator::make($this->request->all(), $rules);

        $validator->after(function ($validator) use ($allowedIncludes, $allowedFields, $allowedFilters) {
            $include = $this->request->query('include');
            if ($include) {
                $requestedIncludes = array_filter(array_map('trim', explode(',', $include)));
                $invalidIncludes = array_diff($requestedIncludes, $allowedIncludes);

                if (! empty($invalidIncludes)) {
                    $validator->errors()->add(
                        'include',
                        'Invalid include(s): ' . implode(', ', $invalidIncludes)
                    );
                }
            }

            $fields = $this->request->query('fields', []);
            if (is_array($fields) && ! empty($allowedFields)) {
                foreach ($fields as $resource => $fieldList) {
                    $requestedFields = is_array($fieldList)
                        ? $fieldList
                        : array_filter(array_map('trim', explode(',', (string) $fieldList)));

                    $invalidFields = array_diff($requestedFields, $allowedFields);

                    if (! empty($invalidFields)) {
                        $validator->errors()->add(
                            "fields.$resource",
                            'Invalid field(s): ' . implode(', ', $invalidFields)
                        );
                    }
                }
            }

            $filter = $this->request->query('filter', []);
            if (is_array($filter) && ! empty($allowedFilters)) {
                foreach ($filter as $field => $value) {
                    if (str_contains((string) $field, ':')) {
                        [$realField] = explode(':', (string) $field, 2);
                        if (! in_array($realField, $allowedFilters, true)) {
                            $validator->errors()->add(
                                "filter.$field",
                                "Filter [$realField] is not allowed."
                            );
                        }
                        continue;
                    }

                    if (! in_array((string) $field, $allowedFilters, true)) {
                        $validator->errors()->add(
                            "filter.$field",
                            "Filter [$field] is not allowed."
                        );
                    }
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $this;
    }

    public function allowedIncludes(array $includes = []): static
    {
        $include = $this->request->query('include');

        if (! $include || empty($includes)) {
            return $this;
        }

        $requestedIncludes = array_filter(array_map('trim', explode(',', $include)));
        $validIncludes = array_values(array_intersect($requestedIncludes, $includes));

        if (! empty($validIncludes)) {
            $this->query->with($validIncludes);
        }

        return $this;
    }

    public function allowedFields(array $fields = [], array $always = []): static
    {
        if (empty($fields)) {
            return $this;
        }

        $table = $this->query->getModel()->getTable();
        $primaryKey = $this->query->getModel()->getKeyName();

        $requested = $this->request->query('fields', []);

        $selectedFields = [];

        if (is_array($requested)) {
            $rootKey = $table;
            $rootRequested = $requested[$rootKey] ?? $requested['default'] ?? null;

            if ($rootRequested) {
                $selectedFields = is_array($rootRequested)
                    ? $rootRequested
                    : array_filter(array_map('trim', explode(',', (string) $rootRequested)));
            }
        }

        if (empty($selectedFields)) {
            return $this;
        }

        $selectedFields = array_values(array_unique(array_merge(
            $selectedFields,
            [$primaryKey],
            $always
        )));

        $validFields = array_values(array_intersect($selectedFields, $fields));

        if (! in_array($primaryKey, $validFields, true) && in_array($primaryKey, $fields, true)) {
            $validFields[] = $primaryKey;
        }

        $include = $this->request->query('include');
        if ($include) {
            $requestedIncludes = array_filter(array_map('trim', explode(',', $include)));

            foreach ($requestedIncludes as $relation) {
                if (! method_exists($this->query->getModel(), $relation)) {
                    continue;
                }

                try {
                    $relationInstance = $this->query->getModel()->{$relation}();

                    if ($relationInstance instanceof Relation) {
                        $foreignKeyName = $this->extractRelationForeignKeyName($relationInstance);

                        if ($foreignKeyName && in_array($foreignKeyName, $fields, true) && ! in_array($foreignKeyName, $validFields, true)) {
                            $validFields[] = $foreignKeyName;
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        if (! empty($validFields)) {
            $qualified = array_map(fn ($field) => "{$table}.{$field}", $validFields);
            $this->query->select($qualified);
        }

        return $this;
    }

    public function allowedFilters(array $filters = []): static
    {
        $requestedFilters = $this->request->query('filter', []);

        if (! is_array($requestedFilters) || empty($requestedFilters) || empty($filters)) {
            return $this;
        }

        foreach ($requestedFilters as $field => $value) {
            if (str_contains((string) $field, ':')) {
                [$realField, $operator] = explode(':', (string) $field, 2);

                if (! in_array($realField, $filters, true)) {
                    continue;
                }

                $this->applyFilter($realField, $operator, $value);
                continue;
            }

            if (! in_array((string) $field, $filters, true)) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $operator => $operatorValue) {
                    $this->applyFilter((string) $field, (string) $operator, $operatorValue);
                }
            } else {
                $this->applyFilter((string) $field, 'eq', $value);
            }
        }

        return $this;
    }

    public function allowedSearch(array $columns = [], ?string $term = null): static
    {
        $search = $term ?? $this->request->query('search');

        if (! $search || empty($columns)) {
            return $this;
        }

        $this->query->where(function ($query) use ($columns, $search) {
            foreach ($columns as $index => $column) {
                if ($index === 0) {
                    $query->where($column, 'like', '%' . $search . '%');
                } else {
                    $query->orWhere($column, 'like', '%' . $search . '%');
                }
            }
        });

        return $this;
    }

    public function allowedSort(array $sortable = [], ?string $default = null): static
    {
        $sort = $this->request->query('sort', $default);

        if (! $sort) {
            return $this;
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, $sortable, true)) {
            return $this;
        }

        $this->query->orderBy($column, $direction);

        return $this;
    }

    public function dateRange(string $column = 'created_at', ?string $from = null, ?string $to = null): static
    {
        $fromDate = $from ?? $this->request->query('from');
        $toDate = $to ?? $this->request->query('to');

        if ($fromDate) {
            $this->query->whereDate($column, '>=', $fromDate);
        }

        if ($toDate) {
            $this->query->whereDate($column, '<=', $toDate);
        }

        return $this;
    }

    public function paginate(?int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage
            ?? (int) $this->request->query('per_page', 15);

        return $this->query->paginate($perPage)->appends($this->request->query());
    }

    public function get()
    {
        return $this->query->get();
    }

    public function first()
    {
        return $this->query->first();
    }

    protected function applyFilter(string $field, string $operator, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        switch (strtolower($operator)) {
            case 'eq':
                $this->query->where($field, '=', $value);
                break;

            case 'neq':
                $this->query->where($field, '!=', $value);
                break;

            case 'gt':
                $this->query->where($field, '>', $value);
                break;

            case 'gte':
                $this->query->where($field, '>=', $value);
                break;

            case 'lt':
                $this->query->where($field, '<', $value);
                break;

            case 'lte':
                $this->query->where($field, '<=', $value);
                break;

            case 'like':
                $this->query->where($field, 'like', '%' . $value . '%');
                break;

            case 'in':
                $values = is_array($value) ? $value : explode(',', (string) $value);
                $values = array_values(array_filter(array_map('trim', $values), fn ($item) => $item !== ''));
                if (! empty($values)) {
                    $this->query->whereIn($field, $values);
                }
                break;

            case 'between':
                $values = is_array($value) ? array_values($value) : explode(',', (string) $value);
                if (count($values) >= 2) {
                    $this->query->whereBetween($field, [$values[0], $values[1]]);
                }
                break;

            case 'null':
                if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                    $this->query->whereNull($field);
                } else {
                    $this->query->whereNotNull($field);
                }
                break;

            default:
                $this->query->where($field, '=', $value);
                break;
        }
    }

    protected function extractRelationForeignKeyName(Relation $relation): ?string
    {
        $qualified = null;

        foreach ([
                     'getQualifiedForeignKeyName',
                     'getQualifiedForeignPivotKeyName',
                     'getQualifiedOwnerKeyName',
                     'getQualifiedParentKeyName',
                 ] as $method) {
            if (method_exists($relation, $method)) {
                try {
                    $qualified = $relation->{$method}();
                    if ($qualified) {
                        break;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        if (! $qualified || ! is_string($qualified)) {
            return null;
        }

        return Arr::last(explode('.', $qualified));
    }
}
