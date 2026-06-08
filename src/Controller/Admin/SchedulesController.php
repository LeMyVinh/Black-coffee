<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class SchedulesController extends AppController
{
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Schedules->find()
            ->contain(['Employees', 'Shifts'])
            ->orderByDesc('work_date');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Employees.name LIKE' => $like,
                'Schedules.work_date LIKE' => $like,
                'Shifts.shift_name LIKE' => $like,
                'Shifts.start_time LIKE' => $like,
                'Shifts.end_time LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Schedules.schedule_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $schedules = $query->all();

        $this->set(compact('schedules', 'searchQuery'));
    }

    public function add()
    {
        $schedule = $this->Schedules->newEmptyEntity();

        if ($this->request->is('post')) {
            $schedule = $this->Schedules->patchEntity($schedule, $this->request->getData());
            if ($this->Schedules->save($schedule)) {
                $this->Flash->success('Đã phân ca.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể phân ca. Một nhân viên không được có 2 ca cùng ngày.');
        }

        $this->setFormLists();
        $this->set(compact('schedule'));
    }

    public function edit(int $id)
    {
        $schedule = $this->Schedules->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $schedule = $this->Schedules->patchEntity($schedule, $this->request->getData());
            if ($this->Schedules->save($schedule)) {
                $this->Flash->success('Đã cập nhật lịch.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật lịch.');
        }

        $this->setFormLists();
        $this->set(compact('schedule'));
    }

    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $schedule = $this->Schedules->get($id);
        $attendanceCount = $this->fetchTable('Attendance')->find()->where(['schedule_id' => $id])->count();

        if ($attendanceCount > 0) {
            $this->Flash->error('Không được xóa lịch đã có chấm công.');

            return $this->redirect(['action' => 'index']);
        }

        if ($this->Schedules->delete($schedule)) {
            $this->Flash->success('Đã xóa lịch.');
        } else {
            $this->Flash->error('Không thể xóa lịch.');
        }

        return $this->redirect(['action' => 'index']);
    }

    private function setFormLists(): void
    {
        $employees = $this->Schedules->Employees->find('list')->orderByAsc('name')->all();
        $shifts = $this->Schedules->Shifts->find('list')->orderByAsc('start_time')->all();
        $this->set(compact('employees', 'shifts'));
    }
}
