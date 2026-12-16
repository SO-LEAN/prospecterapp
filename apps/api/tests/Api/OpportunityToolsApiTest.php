<?php

declare(strict_types=1);

namespace Tests\App\Api;

use Tests\App\Base\ActsAsItsEndpoint;
use Tests\App\Base\ApiTestCase;

/**
 * An AI opens an opportunity, moves it, corrects it, closes it, links its exchanges and erases it as its member does
 * (ADR 0163, 0263).
 */
class OpportunityToolsApiTest extends ApiTestCase
{
    use ActsAsItsEndpoint;

    public function testTheAiOpensAnOpportunity(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('open-opportunity', ['name' => 'Audit SI 2027', 'organizationId' => $this->babbage(), 'dailyRate' => 65000, 'days' => 60]);

        $this->assertSame(['Audit SI 2027', 'discovery', 3900000], [$opportunity['name'], $opportunity['stage'], $opportunity['estimatedAmount']]);
    }

    public function testTheAiMovesAnOpportunity(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('set-opportunity-stage', ['id' => $this->anOpportunity(), 'stage' => 'proposal']);

        $this->assertSame('proposal', $opportunity['stage']);
    }

    public function testTheAiCorrectsAnOpportunity(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('update-opportunity', ['id' => $this->anOpportunity(), 'name' => 'Audit SI 2028']);

        $this->assertSame('Audit SI 2028', $opportunity['name']);
    }

    public function testTheAiWritesAnOpportunitysNotes(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('update-opportunity', ['id' => $this->anOpportunity(), 'name' => 'Audit SI 2027', 'notes' => 'Chez ACME, appel d\'offres en mars']);

        $this->assertSame('Chez ACME, appel d\'offres en mars', $opportunity['notes']);
    }

    public function testTheAiWinsAnOpportunity(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('mark-opportunity-won', ['id' => $this->anOpportunity()]);

        $this->assertSame('won', $opportunity['outcome']);
    }

    public function testTheAiLosesAnOpportunity(): void
    {
        $opportunity = $this->assertTheToolActsAsItsEndpoint('mark-opportunity-lost', ['id' => $this->anOpportunity(), 'reason' => 'timing']);

        $this->assertSame(['lost', 'timing'], [$opportunity['outcome'], $opportunity['lossReason']]);
    }

    public function testTheAiErasesAnOpportunity(): void
    {
        $id = $this->anOpportunity();

        $this->callWithoutHandshake('delete-opportunity', ['id' => $id]);

        $this->requestJson('GET', '/api/opportunities/'.$id);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testTheAiLinksAnExchangeToAnOpportunity(): void
    {
        $exchange = $this->aCallWithBabbage();

        $opportunity = $this->assertTheToolActsAsItsEndpoint('attach-exchange-to-opportunity', ['id' => $this->anOpportunity(), 'exchangeId' => $exchange]);

        $this->assertSame([$exchange], array_column(self::recordsAt($opportunity, 'exchanges'), 'id'));
    }

    public function testTheAiUnlinksAnExchangeFromAnOpportunity(): void
    {
        $exchange = $this->aCallWithBabbage();
        $id = $this->anOpportunity();
        $this->requestJson('POST', sprintf('/api/opportunities/%s/exchanges/%s', $id, $exchange));

        $opportunity = $this->assertTheToolActsAsItsEndpoint('detach-exchange-from-opportunity', ['id' => $id, 'exchangeId' => $exchange]);

        $this->assertSame([], $opportunity['exchanges']);
    }

    private function aCallWithBabbage(): string
    {
        $timeline = $this->requestJson('POST', '/api/organizations/'.$this->babbage().'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => '2026-10-14T16:00:00+00:00']]);

        return self::stringAt($timeline, 'items', 0, 'exchange', 'id');
    }

    private function anOpportunity(): string
    {
        return self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $this->babbage()]), 'id');
    }

    private function babbage(): string
    {
        $this->login();

        return self::stringAt($this->requestJson('GET', '/api/organizations?q=Babbage'), 'items', 0, 'id');
    }
}
