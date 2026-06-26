<?php

namespace Kingsquare\Parser\Banking\Mt940\Engine;

/**
 * @author  onFact (https://www.onfact.be)
 * @license http://opensource.org/licenses/MIT MIT
 */
class Mpos extends Rabo
{
    /**
     * returns the name of the bank.
     *
     * @return string
     */
    protected function parseStatementBank()
    {
        return 'MPOS';
    }

    /**
     * Overloaded: myPOS wraps the :86: subfield across multiple lines, splitting
     * SWIFT tags such as /NAME/ over a line break. Join those continuation lines
     * back together before the Rabo structured parsing runs.
     *
     * @inheritdoc
     */
    public function loadString($string)
    {
        parent::loadString($this->joinWrappedDescriptionLines($string));
    }

    /**
     * Overloaded: myPOS stores the actual booking date per transaction in the
     * :61: line, not in the statement :60F: line.
     *
     * @inheritdoc
     */
    protected function parseTransactionEntryTimestamp()
    {
        $results = [];
        if (preg_match('/^:61:(\d{6})/', $this->getCurrentTransactionData(), $results) && !empty($results[1])) {
            return $this->sanitizeTimestamp($results[1]);
        }

        return parent::parseTransactionEntryTimestamp();
    }

    /**
     * Joins :86: continuation lines (lines not starting with a field tag) onto the
     * :86: line so wrapped SWIFT tags stay intact. The bare account line following a
     * :61: line is left untouched.
     *
     * @param string $rawData
     *
     * @return string
     */
    private function joinWrappedDescriptionLines($rawData)
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawData);
        $result = [];
        $inDescription = false;
        foreach ($lines as $line) {
            if (strpos($line, ':86:') === 0) {
                $inDescription = true;
                $result[] = $line;
                continue;
            }
            if (strpos($line, ':') === 0) {
                $inDescription = false;
                $result[] = $line;
                continue;
            }
            if ($inDescription && !empty($result)) {
                $result[count($result) - 1] .= $line;
                continue;
            }
            $result[] = $line;
        }

        return implode("\n", $result);
    }

    /**
     * Overloaded: applicable for myPOS statements, identified by the MPOS bank
     * identifier in the :25: account line.
     *
     * @inheritdoc
     */
    public static function isApplicable($string)
    {
        return (bool) preg_match('/:25:[A-Z]{2}\d{2}MPOS/', $string);
    }
}
