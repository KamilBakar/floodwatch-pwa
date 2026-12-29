<?php
/**
 * LocationController: turns an HTTP request into [status, data].
 * It never echoes anything itself; the endpoint file sends the one response.
 */
class LocationController
{
    private Location $locations;

    public function __construct(Location $locations)
    {
        $this->locations = $locations;
    }

    /**
     * @param string      $method  HTTP method
     * @param string|null $idParam raw ?id= value, or null if not supplied
     * @param string      $rawBody raw request body (JSON for POST/PUT)
     * @return array{0:int,1:mixed} [status code, data or null]
     */
    public function handle(string $method, ?string $idParam, string $rawBody): array
    {
        // An id, if given, must be a positive whole number.
        $id = null;
        if ($idParam !== null) {
            if (!ctype_digit($idParam) || (int) $idParam < 1) {
                return [400, ['error' => 'Invalid id']];
            }
            $id = (int) $idParam;
        }

        switch ($method) {
            case 'GET':
                return $id === null ? $this->index() : $this->show($id);
            case 'POST':
                if ($id !== null) {
                    return [405, ['error' => 'Method not allowed']];
                }
                return $this->store($rawBody);
            case 'PUT':
                if ($id === null) {
                    return [400, ['error' => 'An id is required']];
                }
                return $this->update($id, $rawBody);
            case 'DELETE':
                if ($id === null) {
                    return [400, ['error' => 'An id is required']];
                }
                return $this->destroy($id);
            default:
                return [405, ['error' => 'Method not allowed']];
        }
    }

    private function index(): array
    {
        return [200, $this->locations->all()];
    }

    private function show(int $id): array
    {
        $location = $this->locations->find($id);
        return $location ? [200, $location] : [404, ['error' => 'Location not found']];
    }

    private function store(string $rawBody): array
    {
        [$input, $bodyError] = $this->readJson($rawBody);
        if ($bodyError) {
            return [400, ['error' => $bodyError]];
        }

        [$clean, $errors] = $this->validate($input);
        if ($errors) {
            return [400, ['error' => 'Validation failed', 'errors' => $errors]];
        }

        $newId = $this->locations->create($clean);
        return [201, $this->locations->find($newId)];
    }

    private function update(int $id, string $rawBody): array
    {
        // Look before you change: does it exist?
        if ($this->locations->find($id) === null) {
            return [404, ['error' => 'Location not found']];
        }

        [$input, $bodyError] = $this->readJson($rawBody);
        if ($bodyError) {
            return [400, ['error' => $bodyError]];
        }

        [$clean, $errors] = $this->validate($input);
        if ($errors) {
            return [400, ['error' => 'Validation failed', 'errors' => $errors]];
        }

        $this->locations->update($id, $clean);
        return [200, $this->locations->find($id)];
    }

    private function destroy(int $id): array
    {
        if ($this->locations->find($id) === null) {
            return [404, ['error' => 'Location not found']];
        }
        $this->locations->delete($id);
        return [204, null];
    }

    /** @return array{0:?array,1:?string} [decoded body, error message] */
    private function readJson(string $rawBody): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            return [null, 'Request body must be valid JSON'];
        }
        return [$data, null];
    }

    /**
     * Check and tidy the input.
     * @return array{0:array,1:array} [clean data, errors keyed by field]
     */
    private function validate(array $input): array
    {
        $errors = [];

        $stationId   = $this->cleanString($input['stationId'] ?? null);
        $stationName = $this->cleanString($input['stationName'] ?? null);
        $riverName   = $this->cleanString($input['riverName'] ?? null);
        $notes       = $this->cleanString($input['notes'] ?? null);

        if ($stationId === null) {
            $errors['stationId'] = 'Station ID is required';
        } elseif (mb_strlen($stationId) > 100) {
            $errors['stationId'] = 'Station ID must be 100 characters or fewer';
        }

        if ($stationName === null) {
            $errors['stationName'] = 'Station name is required';
        } elseif (mb_strlen($stationName) > 255) {
            $errors['stationName'] = 'Station name must be 255 characters or fewer';
        }

        if ($riverName !== null && mb_strlen($riverName) > 255) {
            $errors['riverName'] = 'River name must be 255 characters or fewer';
        }

        if ($notes !== null && mb_strlen($notes) > 2000) {
            $errors['notes'] = 'Notes must be 2000 characters or fewer';
        }

        return [
            [
                'stationId'   => $stationId,
                'stationName' => $stationName,
                'riverName'   => $riverName,
                'notes'       => $notes,
            ],
            $errors,
        ];
    }

    /** Trim strings; empty or non-string values become null. */
    private function cleanString($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        return $value === '' ? null : $value;
    }
}
