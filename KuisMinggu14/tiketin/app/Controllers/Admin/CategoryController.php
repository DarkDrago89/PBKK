<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Kategori acara (FR-012): seminar, konser, pendidikan, festival, komunitas, dst. */
class CategoryController extends BaseController
{
    public function index(): string
    {
        $cats = model(EventCategoryModel::class)->select('event_categories.*, COUNT(events.id) AS event_count')
            ->join('events', 'events.category_id = event_categories.id AND events.deleted_at IS NULL', 'left')
            ->groupBy('event_categories.id')->orderBy('event_categories.id')->findAll();

        return view('admin/categories', ['title' => 'Kategori Event', 'categories' => $cats]);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        model(EventCategoryModel::class)->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id): RedirectResponse
    {
        $cat = model(EventCategoryModel::class)->find($id) ?? $this->notFound();
        if (model(EventModel::class)->withDeleted()->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', "Kategori \"{$cat['category_name']}\" masih dipakai event sehingga tidak dapat dihapus.");
        }
        model(EventCategoryModel::class)->delete($id);
        ActivityLogModel::record('category.delete', "Menghapus kategori {$cat['category_name']}");

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }

    private function save(?int $id): RedirectResponse
    {
        $data = [
            'category_name' => trim((string) $this->request->getPost('category_name')),
            'icon'          => trim((string) $this->request->getPost('icon')),
            'color'         => (string) $this->request->getPost('color'),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ];
        $data['slug'] = url_title($data['category_name'], '-', true);

        $model = model(EventCategoryModel::class);
        $ok    = $id ? $model->update($id, $data + ['id' => $id]) : $model->insert($data);
        if (! $ok) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }
        ActivityLogModel::record('category.save', ($id ? 'Mengubah' : 'Menambah') . " kategori {$data['category_name']}");

        return redirect()->to('/admin/categories')->with('success', 'Kategori disimpan.');
    }
}
