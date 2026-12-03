<?php

namespace App\Services;

use App\Exceptions\CategoryInUseException;
use App\Models\Category;
use Illuminate\Database\QueryException;

class CategoryService
{
    public function create(array $data): Category
    {
        return Category::create(['title' => $data['title']]);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update(['title' => $data['title']]);

        return $category;
    }

    /** @throws CategoryInUseException */
    public function delete(Category $category): void
    {
        $count = $category->polls()->withTrashed()->count();

        if ($count > 0) {
            throw new CategoryInUseException($count);
        }

        try {
            $category->delete();
        } catch (QueryException $e) {
            // Страховка на случай гонки: внешний ключ ON DELETE RESTRICT не даст удалить
            throw new CategoryInUseException($category->polls()->withTrashed()->count());
        }
    }
}