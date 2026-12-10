<?php
declare(strict_types=1);
require_once 'core.php';

/**
 * Unit tests for SSA and CDG.
 */
function testSimpleIfElse(): void
{
    $cfg = new CFG('entry');

    $entry = $cfg->entry;
    $if = $cfg->createBlock('if');
    $then = $cfg->createBlock('then');
    $else = $cfg->createBlock('else');
    $merge = $cfg->createBlock('merge');
    $exit = $cfg->createBlock('exit');

    // control flow
    $entry->addSuccessor($if);
    $if->addSuccessor($then);
    $if->addSuccessor($else);
    $then->addSuccessor($merge);
    $else->addSuccessor($merge);
    $merge->addSuccessor($exit);

    // statements (variable a defined in both branches)
    $then->statements['a'] = ['0']; // a = 0
    $else->statements['a'] = ['1']; // a = 1
    $merge->statements['b'] = ['a + 2']; // b = a + 2

    // SSA construction
    $ssa = new SSAConstructor($cfg);
    // variable definitions per block
    $defs = [
        'a' => ['then', 'else'],
        'b' => ['merge'],
    ];
    $ssa->placePhiFunctions($defs);
    $renamed = $ssa->rename();

    // Expected phi for a in merge
    assert(isset($ssa->getPhiBlocks()['merge']['a']), 'Phi for a should be placed in merge');

    // Check renamed statements
    $expectedThen = ['a_1 = 0'];
    $expectedElse = ['a_2 = 1'];
    $expectedMerge = ['phi a_3', 'b_1 = a_3 + 2'];
    assert($renamed['then'] === $expectedThen, 'Then block rename mismatch');
    assert($renamed['else'] === $expectedElse, 'Else block rename mismatch');
    assert($renamed['merge'] === $expectedMerge, 'Merge block rename mismatch');
}

function testControlDependence(): void
{
    $cfg = new CFG('entry');

    $entry = $cfg->entry;
    $cond = $cfg->createBlock('cond');
    $body = $cfg->createBlock('body');
    $exit = $cfg->createBlock('exit');

    $entry->addSuccessor($cond);
    $cond->addSuccessor($body);
    $cond->addSuccessor($exit);
    $body->addSuccessor($cond); // loop back

    // Build CDG (exit node is 'exit')
    $cdg = new CDGBuilder($cfg, $exit);

    // In this graph, body is control dependent on cond (the loop condition)
    $deps = $cdg->getDependents('cond');
    sort($deps);
    $expected = ['body'];
    sort($expected);
    assert($deps === $expected, 'Body should be control dependent on cond');

    // exit is also control dependent on cond (the false branch)
    $depsCond = $cdg->getDependents('cond');
    assert(in_array('exit', $depsCond, true) === false, 'Exit should not be listed as dependent because it is post-dominator of cond');
}

function testLoopWithPhi(): void
{
    $cfg = new CFG('entry');

    $entry = $cfg->entry;
    $header = $cfg->createBlock('header');
    $body = $cfg->createBlock('body');
    $exit = $cfg->createBlock('exit');

    $entry->addSuccessor($header);
    $header->addSuccessor($body);
    $header->addSuccessor($exit);
    $body->addSuccessor($header); // back edge

    // variable i initialized before loop, incremented inside
    $entry->statements['i'] = ['0'];
    $body->statements['i'] = ['i + 1'];

    $ssa = new SSAConstructor($cfg);
    $defs = [
        'i' => ['entry', 'body'],
    ];
    $ssa->placePhiFunctions($defs);
    $renamed = $ssa->rename();

    // Phi for i should be in header
    assert(isset($ssa->getPhiBlocks()['header']['i']), 'Phi for i should be in header');

    // Check that header has phi and body uses the new version
    $expectedHeader = ['phi i_2'];
    $expectedBody = ['i_3 = i_2 + 1'];
    assert($renamed['header'] === $expectedHeader, 'Header rename mismatch');
    assert($renamed['body'] === $expectedBody, 'Body rename mismatch');
}

// Run tests
testSimpleIfElse();
testControlDependence();
testLoopWithPhi();

echo "All tests passed.\n";
