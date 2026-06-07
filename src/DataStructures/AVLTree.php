<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

/**
 * Node of the AVL tree. Keeps its subtree height so balance factors are O(1).
 * @internal
 */
final class AVLNode
{
    public ?AVLNode $left  = null;
    public ?AVLNode $right = null;
    public int $height = 1;

    /** @param array<int, mixed> $payloads values sharing this key */
    public function __construct(public int|float $key, public array $payloads)
    {
    }
}

/**
 * Self-balancing AVL Tree, keyed by flight price.
 *
 * A plain Binary Search Tree degrades to O(n) when keys arrive in sorted order
 * (a linked list). AVL rotations keep the tree height-balanced — the heights of
 * any node's two subtrees differ by at most one — guaranteeing O(log n) insert,
 * search and, crucially, *range queries* such as "all flights priced 200–600".
 *
 * Duplicate prices are stored as a bucket of payloads on a single node, so the
 * tree's key set stays unique while still holding many flights per price.
 *
 * Complexity:  insert O(log n) · rangeQuery O(log n + k) for k results.
 */
final class AVLTree
{
    private ?AVLNode $root = null;
    private int $count = 0;

    public function insert(int|float $key, mixed $payload): void
    {
        $this->root = $this->insertNode($this->root, $key, $payload);
        $this->count++;
    }

    /**
     * Returns every payload whose key lies within [$low, $high], in ascending
     * key order. Branches that cannot contain in-range keys are pruned, so the
     * traversal touches only O(log n + k) nodes rather than all n.
     *
     * @return array<int, array{key:int|float, payload:mixed}>
     */
    public function rangeQuery(int|float $low, int|float $high): array
    {
        $results = [];
        $this->collectRange($this->root, $low, $high, $results);
        return $results;
    }

    /** In-order traversal of every payload, ascending by key. */
    public function inOrder(): array
    {
        $results = [];
        $this->collectRange($this->root, PHP_INT_MIN, PHP_INT_MAX, $results);
        return $results;
    }

    public function size(): int
    {
        return $this->count;
    }

    public function height(): int
    {
        return $this->nodeHeight($this->root);
    }

    /* ----------------------------- internals ----------------------------- */

    private function insertNode(?AVLNode $node, int|float $key, mixed $payload): AVLNode
    {
        if ($node === null) {
            return new AVLNode($key, [$payload]);
        }
        if ($key < $node->key) {
            $node->left = $this->insertNode($node->left, $key, $payload);
        } elseif ($key > $node->key) {
            $node->right = $this->insertNode($node->right, $key, $payload);
        } else {
            $node->payloads[] = $payload; // duplicate key — bucket it
            return $node;
        }

        $this->updateHeight($node);
        return $this->rebalance($node);
    }

    private function collectRange(?AVLNode $node, int|float $low, int|float $high, array &$out): void
    {
        if ($node === null) { return; }
        if ($node->key > $low) { $this->collectRange($node->left, $low, $high, $out); }
        if ($node->key >= $low && $node->key <= $high) {
            foreach ($node->payloads as $payload) {
                $out[] = ['key' => $node->key, 'payload' => $payload];
            }
        }
        if ($node->key < $high) { $this->collectRange($node->right, $low, $high, $out); }
    }

    private function rebalance(AVLNode $node): AVLNode
    {
        $balance = $this->balanceFactor($node);

        // Left-heavy
        if ($balance > 1) {
            if ($this->balanceFactor($node->left) < 0) {
                $node->left = $this->rotateLeft($node->left); // Left-Right
            }
            return $this->rotateRight($node);
        }
        // Right-heavy
        if ($balance < -1) {
            if ($this->balanceFactor($node->right) > 0) {
                $node->right = $this->rotateRight($node->right); // Right-Left
            }
            return $this->rotateLeft($node);
        }
        return $node;
    }

    private function rotateRight(AVLNode $y): AVLNode
    {
        $x = $y->left;
        $y->left = $x->right;
        $x->right = $y;
        $this->updateHeight($y);
        $this->updateHeight($x);
        return $x;
    }

    private function rotateLeft(AVLNode $x): AVLNode
    {
        $y = $x->right;
        $x->right = $y->left;
        $y->left = $x;
        $this->updateHeight($x);
        $this->updateHeight($y);
        return $y;
    }

    private function updateHeight(AVLNode $node): void
    {
        $node->height = 1 + max($this->nodeHeight($node->left), $this->nodeHeight($node->right));
    }

    private function nodeHeight(?AVLNode $node): int
    {
        return $node?->height ?? 0;
    }

    private function balanceFactor(AVLNode $node): int
    {
        return $this->nodeHeight($node->left) - $this->nodeHeight($node->right);
    }
}
