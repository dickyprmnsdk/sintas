import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Chat formatting in the familiar messenger style:
 * *bold*, _italic_, ~strikethrough~, `code`, and lines starting with
 * "- " (bullets) or "1. " (numbered). Rendered as React elements only, so
 * message text can never inject HTML.
 */
export const FORMAT_MARKERS = {
    bold: '*',
    italic: '_',
    strike: '~',
    code: '`',
} as const;

export type FormatStyle = keyof typeof FORMAT_MARKERS;

const INLINE_PATTERN =
    /(?<![\p{L}\p{N}*_~`])(`[^`\n]+`|\*\S(?:[^*\n]*\S)?\*|_\S(?:[^_\n]*\S)?_|~\S(?:[^~\n]*\S)?~)(?![\p{L}\p{N}])/u;

const BULLET_PATTERN = /^\s*[-•]\s+(.*)$/;
const NUMBERED_PATTERN = /^\s*\d+[.)]\s+(.*)$/;

function renderInline(text: string, keyPrefix: string): ReactNode[] {
    const nodes: ReactNode[] = [];
    let rest = text;
    let index = 0;

    while (rest !== '') {
        const match = INLINE_PATTERN.exec(rest);

        if (match === null) {
            nodes.push(rest);
            break;
        }

        if (match.index > 0) {
            nodes.push(rest.slice(0, match.index));
        }

        const token = match[0];
        const inner = token.slice(1, -1);
        const key = `${keyPrefix}-${index++}`;

        switch (token[0]) {
            case '`':
                nodes.push(
                    <code
                        key={key}
                        className="rounded bg-black/10 px-1 py-0.5 font-mono text-[0.85em] dark:bg-white/15"
                    >
                        {inner}
                    </code>,
                );
                break;
            case '*':
                nodes.push(
                    <strong key={key} className="font-semibold">
                        {renderInline(inner, key)}
                    </strong>,
                );
                break;
            case '_':
                nodes.push(<em key={key}>{renderInline(inner, key)}</em>);
                break;
            default:
                nodes.push(<s key={key}>{renderInline(inner, key)}</s>);
        }

        rest = rest.slice(match.index + token.length);
    }

    return nodes;
}

type Block =
    | { kind: 'text'; lines: string[] }
    | { kind: 'bullet' | 'numbered'; items: string[] };

function toBlocks(text: string): Block[] {
    const blocks: Block[] = [];

    for (const line of text.split('\n')) {
        const bullet = BULLET_PATTERN.exec(line);
        const numbered = bullet ? null : NUMBERED_PATTERN.exec(line);
        const kind = bullet ? 'bullet' : numbered ? 'numbered' : 'text';
        const last = blocks.at(-1);

        if (kind === 'text') {
            if (last?.kind === 'text') {
                last.lines.push(line);
            } else {
                blocks.push({ kind: 'text', lines: [line] });
            }

            continue;
        }

        const item = (bullet ?? numbered)![1];

        if (last?.kind === kind) {
            last.items.push(item);
        } else {
            blocks.push({ kind, items: [item] });
        }
    }

    return blocks;
}

export function FormattedText({
    text,
    className,
}: {
    text: string;
    className?: string;
}) {
    return (
        <div className={cn('grid gap-1 break-words', className)}>
            {toBlocks(text).map((block, blockIndex) => {
                if (block.kind === 'text') {
                    return (
                        <p key={blockIndex} className="whitespace-pre-line">
                            {block.lines.map((line, lineIndex) => (
                                <span key={lineIndex}>
                                    {lineIndex > 0 && '\n'}
                                    {renderInline(
                                        line,
                                        `${blockIndex}-${lineIndex}`,
                                    )}
                                </span>
                            ))}
                        </p>
                    );
                }

                const ListTag = block.kind === 'bullet' ? 'ul' : 'ol';

                return (
                    <ListTag
                        key={blockIndex}
                        className={cn(
                            'grid gap-0.5 pl-5',
                            block.kind === 'bullet'
                                ? 'list-disc'
                                : 'list-decimal',
                        )}
                    >
                        {block.items.map((item, itemIndex) => (
                            <li key={itemIndex}>
                                {renderInline(
                                    item,
                                    `${blockIndex}-${itemIndex}`,
                                )}
                            </li>
                        ))}
                    </ListTag>
                );
            })}
        </div>
    );
}

/**
 * The text without formatting markers, for one-line previews.
 */
export function stripFormatting(text: string): string {
    let result = text.replace(/\n/g, ' ');
    let previous = '';

    while (previous !== result) {
        previous = result;
        result = result.replace(INLINE_PATTERN, (token) => token.slice(1, -1));
    }

    return result;
}
