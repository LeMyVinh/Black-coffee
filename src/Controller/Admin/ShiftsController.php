<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Table\ShiftsTable;

class ShiftsController extends AppController
{
    /**
     * Lists the fixed Black Coffee shifts for schedule/attendance management.
     */
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Shifts->find()->orderByAsc('start_time');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Shifts.shift_name LIKE' => $like,
                'Shifts.start_time LIKE' => $like,
                'Shifts.end_time LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Shifts.shift_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $shifts = $query->all();
        $this->set(compact('shifts', 'searchQuery'));
    }

    /**
     * Creates one of the allowed fixed shifts when it does not already exist.
     */
    public function add()
    {
        $shift = $this->Shifts->newEmptyEntity();

        if ($this->request->is('post')) {
            $shift = $this->Shifts->patchEntity($shift, $this->request->getData());
            if ($this->Shifts->save($shift)) {
                $this->Flash->success('Đã tạo ca.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể tạo ca. Giờ kết thúc phải sau giờ bắt đầu.');
        }

        $fixedShifts = ShiftsTable::FIXED_SHIFTS;
        $this->set(compact('shift', 'fixedShifts'));
    }

    /**
     * Edits a shift while preserving the fixed shift time definitions.
     */
    public function edit(int $id)
    {
        $shift = $this->Shifts->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $shift = $this->Shifts->patchEntity($shift, $this->request->getData());
            if ($this->Shifts->save($shift)) {
                $this->Flash->success('Đã cập nhật ca.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật ca.');
        }

        $fixedShifts = ShiftsTable::FIXED_SHIFTS;
        $this->set(compact('shift', 'fixedShifts'));
    }

    /**
     * Deletes an unused shift, but blocks deletion when schedules depend on it.
     */
    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $shift = $this->Shifts->get($id);
        $scheduleCount = $this->fetchTable('Schedules')->find()->where(['shift_id' => $id])->count();

        if ($scheduleCount > 0) {
            $this->Flash->error('Không được xóa ca đã được phân lịch.');

            return $this->redirect(['action' => 'index']);
        }

        if ($this->Shifts->delete($shift)) {
            $this->Flash->success('Đã xóa ca.');
        } else {
            $this->Flash->error('Không thể xóa ca.');
        }

        return $this->redirect(['action' => 'index']);
    }
}
