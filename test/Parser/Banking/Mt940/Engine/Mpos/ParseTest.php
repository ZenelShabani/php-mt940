<?php

namespace Kingsquare\Parser\Banking\Mt940\Engine\Mpos;

use Kingsquare\Parser\Banking\Mt940;
use Kingsquare\Parser\Banking\Mt940\Engine\Mpos;

/**
 *
 */
class ParseTest extends \PHPUnit_Framework_TestCase
{
    /**
     * @var Mpos
     */
    private $engine;

    /**
     * @var bool
     */
    private $removeIBAN;

    protected function setUp()
    {
        $this->removeIBAN = Mt940::$removeIBAN;
        Mt940::$removeIBAN = false;
        $this->engine = new Mpos();
        $this->engine->loadString(file_get_contents(__DIR__ . '/sample'));
    }

    protected function tearDown()
    {
        Mt940::$removeIBAN = $this->removeIBAN;
    }

    public function testParseStatementBank()
    {
        $method = new \ReflectionMethod($this->engine, 'parseStatementBank');
        $method->setAccessible(true);
        $this->assertEquals('MPOS', $method->invoke($this->engine));
    }

    public function testIsApplicableForMposStatement()
    {
        $this->assertTrue(Mpos::isApplicable(file_get_contents(__DIR__ . '/sample')));
    }

    public function testParsesSingleStatementWithAllTransactions()
    {
        $statements = $this->engine->parse();

        $this->assertCount(1, $statements);
        $this->assertSame('IE00MPOS00000000000000', $statements[0]->getAccount());
        $this->assertCount(3, $statements[0]->getTransactions());
    }

    public function testParsesEntryTimestampFromTransactionLine()
    {
        $statements = $this->engine->parse();
        $transactions = $statements[0]->getTransactions();

        $this->assertSame('29-05-2026', $transactions[0]->getEntryTimestamp('d-m-Y'));
        $this->assertSame('23-05-2026', $transactions[2]->getEntryTimestamp('d-m-Y'));
    }

    public function testParsesDebitTransaction()
    {
        $statements = $this->engine->parse();
        $debit = $statements[0]->getTransactions()[0];

        $this->assertSame('D', $debit->getDebitCredit());
        $this->assertSame(100.0, $debit->getPrice());
    }

    public function testParsesCreditCounterpartyFromWrappedSubfield()
    {
        $statements = $this->engine->parse();
        $credit = $statements[0]->getTransactions()[2];

        $this->assertSame('C', $credit->getDebitCredit());
        $this->assertSame(187.28, $credit->getPrice());
        $this->assertSame('NL00RABO0000000000', $credit->getAccount());
        $this->assertSame('Company A', $credit->getAccountName());
    }

    public function testParsesDescriptionFromRemiSubfield()
    {
        $statements = $this->engine->parse();
        $transactions = $statements[0]->getTransactions();

        $this->assertSame('Fee for payment request, -0.30 EUR/ *', $transactions[1]->getDescription());
        $this->assertSame('Received payments , 187.28 EUR/ *', $transactions[2]->getDescription());
    }
}
