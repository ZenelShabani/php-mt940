<?php

namespace Kingsquare\Parser\Banking\Mt940\Engine;

use Kingsquare\Parser\Banking\Mt940\Engine;

/**
 * @author  onFact (https://www.onfact.be)
 * @license http://opensource.org/licenses/MIT MIT
 */
class Mpos extends Engine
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
     * back together before parsing runs.
     *
     * @inheritdoc
     */
    public function loadString($string)
    {
        parent::loadString($this->joinWrappedDescriptionLines($string));
    }

    /**
     * Overloaded: myPOS stores the counterparty account on a bare line between the
     * :61: and :86: lines.
     *
     * @inheritdoc
     */
    protected function parseTransactionAccount()
    {
        $results = [];
        if (preg_match('/^:61:.*\n(?!:)(.+)/m', $this->getCurrentTransactionData(), $results)
            && !empty($results[1])
        ) {
            return $this->sanitizeAccount($results[1]);
        }

        return '';
    }

    /**
     * Overloaded: myPOS stores the counterparty name in the /NAME/ subfield of :86:.
     *
     * @inheritdoc
     */
    protected function parseTransactionAccountName()
    {
        $results = [];
        if (preg_match('#/NAME/(.+?)/REMI/#s', $this->getCurrentTransactionData(), $results)) {
            $accountName = trim($results[1]);
            if (!empty($accountName)) {
                return $this->sanitizeAccountName($accountName);
            }
        }

        return '';
    }

    /**
     * Overloaded: myPOS encapsulates the description with /REMI/, terminated by /ISDT/.
     *
     * @inheritdoc
     */
    protected function sanitizeDescription($string)
    {
        $description = parent::sanitizeDescription($string);
        if (strpos($description, '/REMI/') !== false
            && preg_match('#/REMI/(.*?)(?:/ISDT/|$)#s', $description, $results) && !empty($results[1])
        ) {
            return $results[1];
        }

        return $description;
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
