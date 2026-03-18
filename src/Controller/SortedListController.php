<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Controller;

use OpenApi\Attributes as OA;
use ShipMonk\SortedLinkedList\Exception\DuplicateListException;
use ShipMonk\SortedLinkedList\Exception\InvalidValueException;
use ShipMonk\SortedLinkedList\Exception\ListNotFoundException;
use ShipMonk\SortedLinkedList\Service\SortedListService;
use ShipMonk\SortedLinkedList\ValueType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use function is_array;
use function is_string;
use function json_decode;
use function mb_strlen;

#[OA\Tag(name: 'Sorted Lists')]
#[Route('/lists', name: 'api_lists_')]
final class SortedListController extends AbstractController
{

    public function __construct(private readonly SortedListService $service)
    {
    }

    #[OA\Get(
        path: '/api/lists',
        summary: 'Get all sorted lists',
        tags: ['Sorted Lists'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Array of all sorted lists with name, type, and item count'
            ),
        ]
    )]
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json(['data' => $this->service->getAll(), 'success' => true]);
    }

    #[OA\Post(
        path: '/api/lists',
        summary: 'Create a new sorted list',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'valueType'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'scores'),
                    new OA\Property(property: 'valueType', type: 'string', enum: ['int', 'string'], example: 'int'),
                ]
            )
        ),
        tags: ['Sorted Lists'],
        responses: [
            new OA\Response(response: 201, description: 'List created'),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 409, description: 'List with this name already exists'),
        ]
    )]
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);
        $name = $this->getString($data, 'name');
        $valueType = ValueType::tryFrom($this->getString($data, 'valueType'));

        if ($name === '' || $valueType === null) {
            return $this->errorResponse('Missing or invalid fields: name, valueType');
        }

        if (mb_strlen($name) > 255) {
            return $this->errorResponse('Name must not exceed 255 characters');
        }

        try {
            $summary = $this->service->create($name, $valueType);
        } catch (DuplicateListException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        }

        return $this->json(['data' => $summary, 'success' => true], Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/api/lists/{name}',
        summary: 'Get a sorted list with all items',
        tags: ['Sorted Lists'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List detail with sorted items'),
            new OA\Response(response: 404, description: 'List not found'),
        ]
    )]
    #[Route('/{name}', name: 'show', methods: ['GET'])]
    public function show(string $name): JsonResponse
    {
        try {
            $detail = $this->service->getDetail($name);
        } catch (ListNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }

        return $this->json(['data' => $detail, 'success' => true]);
    }

    #[OA\Post(
        path: '/api/lists/{name}/items',
        summary: 'Add an item to a sorted list',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['value'],
                properties: [
                    new OA\Property(property: 'value', oneOf: [
                        new OA\Schema(type: 'integer', example: 42),
                        new OA\Schema(type: 'string', example: 'hello'),
                    ]),
                ]
            )
        ),
        tags: ['Sorted Lists'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Item added, returns sorted items'),
            new OA\Response(response: 400, description: 'Invalid value type'),
            new OA\Response(response: 404, description: 'List not found'),
        ]
    )]
    #[Route('/{name}/items', name: 'add_item', methods: ['POST'])]
    public function addItem(string $name, Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);

        if (!isset($data['value'])) {
            return $this->errorResponse('Missing field: value');
        }

        try {
            $items = $this->service->addItem($name, $data['value']);
        } catch (ListNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (InvalidValueException $e) {
            return $this->errorResponse($e->getMessage());
        }

        return $this->json(['data' => ['items' => $items], 'success' => true]);
    }

    #[OA\Delete(
        path: '/api/lists/{name}/items/{value}',
        summary: 'Remove an item from a sorted list',
        tags: ['Sorted Lists'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'value', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Item removed, returns remaining items'),
            new OA\Response(response: 400, description: 'Invalid value type'),
            new OA\Response(response: 404, description: 'List or value not found'),
        ]
    )]
    #[Route('/{name}/items/{value}', name: 'remove_item', methods: ['DELETE'])]
    public function removeItem(string $name, string $value): JsonResponse
    {
        try {
            $items = $this->service->removeItem($name, $value);
        } catch (ListNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (InvalidValueException $e) {
            return $this->errorResponse($e->getMessage());
        }

        if ($items === null) {
            return $this->errorResponse('Value not found in list', Response::HTTP_NOT_FOUND);
        }

        return $this->json(['data' => ['items' => $items], 'success' => true]);
    }

    #[OA\Delete(
        path: '/api/lists/{name}',
        summary: 'Delete a sorted list',
        tags: ['Sorted Lists'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List deleted'),
            new OA\Response(response: 404, description: 'List not found'),
        ]
    )]
    #[Route('/{name}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $name): JsonResponse
    {
        try {
            $this->service->delete($name);
        } catch (ListNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }

        return $this->json(['success' => true]);
    }

    /** @param array<string, mixed> $data */
    private function getString(array $data, string $key): string
    {
        $raw = $data[$key] ?? '';

        return is_string($raw)
            ? $raw
            : '';
    }

    /** @return array<string, mixed> */
    private function decodeJson(Request $request): array
    {
        $decoded = json_decode($request->getContent(), true);

        if (!is_array($decoded)) {
            return [];
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function errorResponse(string $message, int $status = Response::HTTP_BAD_REQUEST): JsonResponse
    {
        return $this->json(['error' => $message, 'success' => false], $status);
    }

}
