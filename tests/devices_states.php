<?php
// Standalone regression test: load the tool without starting the Jeedom HTTP endpoint.
$source = file_get_contents(__DIR__ . '/../api/mcp.php');
$start = strpos($source, 'function tool_devices_states(');
$end = strpos($source, 'function tool_device_get_history(', $start);
if ($start === false || $end === false) throw new RuntimeException('Cannot find tool_devices_states');
eval(substr($source, $start, $end - $start));

class eqLogic {
    public static function all(): array {
        return [new self(70, 2, ['light']), new self(71, 2, ['heating']), new self(72, 3, ['light'])];
    }

    private $id;
    private $room_id;
    private $categories;

    public function __construct(int $id, int $room_id, array $categories) {
        $this->id = $id;
        $this->room_id = $room_id;
        $this->categories = $categories;
    }

    public function getId(): int { return $this->id; }
    public function getObject_id(): int { return $this->room_id; }
    public function getCategory(string $category): bool { return in_array($category, $this->categories, true); }
}

class cmd {
    public static function all(): array { return []; }
}

function acl_check(string $domain, string $operation): void {}
function fmt_state_map(array $commands): array { return []; }

$cases = [
    'equipment ID' => [[70], null, null, [70]],
    'empty categories' => [[70], [], null, [70]],
    'empty room IDs' => [[70], null, [], [70]],
    'empty equipment IDs' => [[], null, [2], [70, 71]],
    'null filters' => [null, ['light'], null, [70, 72]],
];

foreach ($cases as $name => $case) {
    list($equipment_ids, $categories, $room_ids, $expected) = $case;
    $actual = array_column(tool_devices_states($equipment_ids, $categories, $room_ids), 'id');
    if ($actual !== $expected) {
        throw new RuntimeException($name . ': expected ' . json_encode($expected) . ', got ' . json_encode($actual));
    }
}

foreach ([[], null] as $empty) {
    try {
        tool_devices_states($empty, $empty, $empty);
        throw new RuntimeException('Expected an error for three empty filters');
    } catch (Exception $e) {
        if ($e->getMessage() !== 'Provide at least one of: equipment_ids, categories, room_ids') throw $e;
    }
}

echo "devices_states: OK\n";
