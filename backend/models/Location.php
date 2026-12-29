<?php
/**
 * Location model: all SQL for the `locations` table lives here.
 * Every query uses prepared statements.
 */
class Location
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Base query: each location plus how many actions it has. */
    private const SELECT = "
        SELECT l.id, l.station_id, l.station_name, l.river_name, l.notes, l.created_at,
               COUNT(a.id) AS total_actions,
               COALESCE(SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_actions
        FROM locations l
        LEFT JOIN preparedness_actions a ON a.location_id = l.id";

    private const GROUP = "
        GROUP BY l.id, l.station_id, l.station_name, l.river_name, l.notes, l.created_at";

    public function all(): array
    {
        $stmt = $this->db->prepare(self::SELECT . self::GROUP . " ORDER BY l.station_name");
        $stmt->execute();
        return array_map([$this, 'toApi'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE l.id = :id" . self::GROUP);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->toApi($row) : null;
    }

    /** @return int the new location's id */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO locations (station_id, station_name, river_name, notes)
             VALUES (:station_id, :station_name, :river_name, :notes)"
        );
        $stmt->execute([
            ':station_id'   => $data['stationId'],
            ':station_name' => $data['stationName'],
            ':river_name'   => $data['riverName'],
            ':notes'        => $data['notes'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE locations
             SET station_id = :station_id, station_name = :station_name,
                 river_name = :river_name, notes = :notes
             WHERE id = :id"
        );
        $stmt->execute([
            ':station_id'   => $data['stationId'],
            ':station_name' => $data['stationName'],
            ':river_name'   => $data['riverName'],
            ':notes'        => $data['notes'],
            ':id'           => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM locations WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    /** Database row (snake_case) -> API shape (camelCase, real numbers). */
    private function toApi(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'stationId'      => $row['station_id'],
            'stationName'    => $row['station_name'],
            'riverName'      => $row['river_name'],
            'notes'          => $row['notes'],
            'createdAt'      => $row['created_at'],
            'totalActions'   => (int) $row['total_actions'],
            'pendingActions' => (int) $row['pending_actions'],
        ];
    }
}
