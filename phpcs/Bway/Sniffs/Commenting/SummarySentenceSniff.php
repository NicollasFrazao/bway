<?php

declare(strict_types=1);

namespace Bway\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * The sniff that checks the summary of a doc comment is one sentence, ending with a full stop.
 *
 * The summary is the text before the first tag, up to the first blank line; what follows the blank
 * line is the long description, which this sniff leaves alone. A comment made only of tags, such
 * as an inline `@var`, has no summary and is not its concern.
 */
final class SummarySentenceSniff implements Sniff
{
    /**
     * Registers the doc comment tokens this sniff reads.
     *
     * @return list<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG];
    }

    /**
     * Reports a summary whose last line does not end with a full stop.
     *
     * The `Sniff` interface declares `$stackPtr` without a type, and PHP does not let an
     * implementation narrow it, so the type stays in the doc comment.
     *
     * @param  int  $stackPtr  Position of the doc comment's opening tag.
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
     */
    public function process(File $phpcsFile, $stackPtr): void
    {
        $last = $this->lastSummaryString($phpcsFile, $stackPtr);

        if ($last === null) {
            return;
        }

        if (str_ends_with(rtrim($phpcsFile->getTokens()[$last]['content']), '.')) {
            return;
        }

        $phpcsFile->addError('End the summary of a doc comment with a full stop: it is one sentence.', $last, 'MissingFullStop');
    }

    /**
     * Finds the last string of the summary: before the first tag, and before the first blank line.
     *
     * Returns null for a comment without a summary.
     */
    private function lastSummaryString(File $phpcsFile, int $opener): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $tokens[$opener]['comment_tags'][0] ?? $tokens[$opener]['comment_closer'];
        $last = null;
        $string = $phpcsFile->findNext(T_DOC_COMMENT_STRING, $opener + 1, $end);

        while ($string !== false) {
            if (
                $last !== null
                && $tokens[$string]['line'] > $tokens[$last]['line'] + 1
            ) {
                break;
            }

            $last = $string;
            $string = $phpcsFile->findNext(T_DOC_COMMENT_STRING, $string + 1, $end);
        }

        return $last;
    }
}
