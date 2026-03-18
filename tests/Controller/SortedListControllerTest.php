<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function str_repeat;

final class SortedListControllerTest extends WebTestCase
{

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $classes = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($classes);
        $schemaTool->createSchema($classes);
    }

    // === GET /api/lists ===

    public function testGetAllListsReturnsEmptyArray(): void
    {
        $this->client->request('GET', '/api/lists');

        self::assertResponseIsSuccessful();

        $body = $this->decodeResponse();
        self::assertTrue($body['success']);
        self::assertSame([], $body['data']);
    }

    public function testGetAllListsReturnsCreatedLists(): void
    {
        $this->createList('scores', 'int');
        $this->createList('names', 'string');

        $this->client->request('GET', '/api/lists');

        self::assertResponseIsSuccessful();

        $data = $this->decodeResponseData();
        self::assertCount(2, $data);
    }

    // === POST /api/lists ===

    public function testCreateListReturns201(): void
    {
        $this->postJson('/api/lists', ['name' => 'scores', 'valueType' => 'int']);

        self::assertResponseStatusCodeSame(201);

        $data = $this->decodeResponseData();
        self::assertSame('scores', $data['name']);
        self::assertSame('int', $data['valueType']);
        self::assertSame(0, $data['itemCount']);
    }

    public function testCreateListWithMissingFieldsReturns400(): void
    {
        $this->postJson('/api/lists', []);

        self::assertResponseStatusCodeSame(400);

        $body = $this->decodeResponse();
        self::assertFalse($body['success']);
    }

    public function testCreateListWithInvalidTypeReturns400(): void
    {
        $this->postJson('/api/lists', ['name' => 'test', 'valueType' => 'float']);

        self::assertResponseStatusCodeSame(400);
    }

    public function testCreateListWithLongNameReturns400(): void
    {
        $this->postJson('/api/lists', ['name' => str_repeat('a', 256), 'valueType' => 'int']);

        self::assertResponseStatusCodeSame(400);

        $error = $this->decodeResponseError();
        self::assertStringContainsString('255', $error);
    }

    public function testCreateDuplicateListReturns409(): void
    {
        $this->createList('scores', 'int');

        $this->postJson('/api/lists', ['name' => 'scores', 'valueType' => 'int']);

        self::assertResponseStatusCodeSame(409);

        $body = $this->decodeResponse();
        self::assertFalse($body['success']);
    }

    // === GET /api/lists/{name} ===

    public function testShowListReturns200(): void
    {
        $this->createList('scores', 'int');

        $this->client->request('GET', '/api/lists/scores');

        self::assertResponseIsSuccessful();

        $data = $this->decodeResponseData();
        self::assertSame('scores', $data['name']);
        self::assertSame('int', $data['valueType']);
        self::assertSame([], $data['items']);
    }

    public function testShowMissingListReturns404(): void
    {
        $this->client->request('GET', '/api/lists/nonexistent');

        self::assertResponseStatusCodeSame(404);
    }

    // === POST /api/lists/{name}/items ===

    public function testAddItemReturns200(): void
    {
        $this->createList('scores', 'int');

        $this->postJson('/api/lists/scores/items', ['value' => 42]);
        self::assertResponseIsSuccessful();

        $this->postJson('/api/lists/scores/items', ['value' => 10]);
        self::assertResponseIsSuccessful();

        $data = $this->decodeResponseData();
        self::assertSame([10, 42], $data['items']);
    }

    public function testAddStringItemToStringList(): void
    {
        $this->createList('names', 'string');

        $this->postJson('/api/lists/names/items', ['value' => 'banana']);
        $this->postJson('/api/lists/names/items', ['value' => 'apple']);

        $data = $this->decodeResponseData();
        self::assertSame(['apple', 'banana'], $data['items']);
    }

    public function testAddItemWithMissingValueReturns400(): void
    {
        $this->createList('scores', 'int');

        $this->postJson('/api/lists/scores/items', []);

        self::assertResponseStatusCodeSame(400);
    }

    public function testAddItemToMissingListReturns404(): void
    {
        $this->postJson('/api/lists/nonexistent/items', ['value' => 1]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testAddInvalidValueTypeReturns400(): void
    {
        $this->createList('scores', 'int');

        $this->postJson('/api/lists/scores/items', ['value' => 'not-a-number']);

        self::assertResponseStatusCodeSame(400);

        $error = $this->decodeResponseError();
        self::assertStringContainsString('integer', $error);
    }

    public function testAddLargeIntegerReturns400(): void
    {
        $this->createList('scores', 'int');

        $this->postJson('/api/lists/scores/items', ['value' => 65_546_457_658_568]);

        self::assertResponseStatusCodeSame(400);

        $error = $this->decodeResponseError();
        self::assertStringContainsString('between', $error);
    }

    // === DELETE /api/lists/{name}/items/{value} ===

    public function testRemoveItemReturns200(): void
    {
        $this->createList('scores', 'int');
        $this->postJson('/api/lists/scores/items', ['value' => 1]);
        $this->postJson('/api/lists/scores/items', ['value' => 2]);
        $this->postJson('/api/lists/scores/items', ['value' => 3]);

        $this->client->request('DELETE', '/api/lists/scores/items/2');

        self::assertResponseIsSuccessful();

        $data = $this->decodeResponseData();
        self::assertSame([1, 3], $data['items']);
    }

    public function testRemoveMissingValueReturns404(): void
    {
        $this->createList('scores', 'int');
        $this->postJson('/api/lists/scores/items', ['value' => 1]);

        $this->client->request('DELETE', '/api/lists/scores/items/99');

        self::assertResponseStatusCodeSame(404);
    }

    // === DELETE /api/lists/{name} ===

    public function testDeleteListReturns200(): void
    {
        $this->createList('scores', 'int');

        $this->client->request('DELETE', '/api/lists/scores');

        self::assertResponseIsSuccessful();

        $body = $this->decodeResponse();
        self::assertTrue($body['success']);

        // Verify it's gone
        $this->client->request('GET', '/api/lists/scores');
        self::assertResponseStatusCodeSame(404);
    }

    public function testDeleteMissingListReturns404(): void
    {
        $this->client->request('DELETE', '/api/lists/nonexistent');

        self::assertResponseStatusCodeSame(404);
    }

    // === Full workflow ===

    public function testFullCrudWorkflow(): void
    {
        // Create
        $this->createList('workflow', 'int');

        // Add items
        $this->postJson('/api/lists/workflow/items', ['value' => 30]);
        $this->postJson('/api/lists/workflow/items', ['value' => 10]);
        $this->postJson('/api/lists/workflow/items', ['value' => 20]);

        // Verify sorted order
        $this->client->request('GET', '/api/lists/workflow');
        $data = $this->decodeResponseData();
        self::assertSame([10, 20, 30], $data['items']);

        // Remove middle
        $this->client->request('DELETE', '/api/lists/workflow/items/20');
        $data = $this->decodeResponseData();
        self::assertSame([10, 30], $data['items']);

        // Delete list
        $this->client->request('DELETE', '/api/lists/workflow');
        self::assertResponseIsSuccessful();

        // Verify deleted
        $this->client->request('GET', '/api/lists');
        $body = $this->decodeResponse();
        self::assertSame([], $body['data']);
    }

    private function createList(string $name, string $valueType): void
    {
        $this->postJson('/api/lists', ['name' => $name, 'valueType' => $valueType]);
    }

    /** @param array<string, mixed> $body */
    private function postJson(string $uri, array $body): void
    {
        $this->client->request('POST', $uri, [], [], ['CONTENT_TYPE' => 'application/json'], (string) json_encode($body));
    }

    /** @return array<string, mixed> */
    private function decodeResponse(): array
    {
        $content = (string) $this->client->getResponse()->getContent();
        $decoded = json_decode($content, true);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** @return array<string, mixed> */
    private function decodeResponseData(): array
    {
        $body = $this->decodeResponse();
        $data = $body['data'] ?? null;
        self::assertIsArray($data);

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function decodeResponseError(): string
    {
        $body = $this->decodeResponse();
        $error = $body['error'] ?? null;
        self::assertIsString($error);

        return $error;
    }

}
