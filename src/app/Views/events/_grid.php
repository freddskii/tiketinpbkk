<div class="event-grid <?= count($events) > 2 ? 'event-grid-many' : '' ?>">
    <?php foreach ($events as $e) echo view('events/_card', ['e' => $e]); ?>
</div>
