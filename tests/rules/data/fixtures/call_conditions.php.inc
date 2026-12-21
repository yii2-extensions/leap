<?php

declare(strict_types=1);

namespace leap\fixture\conditions;

class Probe
{
    public function count(...$arguments): void {}

    public function in($value = 4): void {}

    public function matches($value = ''): void {}

    public function contains($first = null, $filters = []): void {}

    public function notArray($value = null): void {}

    public function closure($first = null, $closure = null): void {}
}

final class Calls
{
    /**
     * @param 4|5 $fourOrFive
     * @param 4|6 $fourOrSix
     * @param 'a.b'|'a.b.c' $pathOrDeep
     * @param array{'a.b.c'}|array{'x.y.z'} $deepArrays
     * @param array{'a.b.c'}|array{'a'} $mixedArrays
     */
    public function run(
        Probe $probe,
        array $list,
        int $int,
        string $string,
        $fourOrFive,
        $fourOrSix,
        $pathOrDeep,
        $deepArrays,
        $mixedArrays,
        mixed $mixed,
    ): void {
        $probe->count(1);
        $probe->count();
        $probe->count(1, 2);
        $probe->count(...$list);
        $probe->count(arguments: 1);

        $probe->in();
        $probe->in(4);
        $probe->in(5);
        $probe->in($fourOrFive);
        $probe->in($fourOrSix);
        $probe->in($int);
        $probe->in(value: 4);

        $probe->matches('a.b.c');
        $probe->matches($pathOrDeep);
        $probe->matches('a.b');
        $probe->matches($string);
        $probe->matches();
        $probe->matches(...['a.b.c']);

        $probe->contains(null, ['a', 'a.b.c']);
        $probe->contains(null, $deepArrays);
        $probe->contains(null, $mixedArrays);
        $probe->contains(null, ['a', 'a.b']);
        $probe->contains(null, $list);
        $probe->contains(null);

        $probe->notArray('a');
        $probe->notArray($list);
        $probe->notArray($mixed);
        $probe->notArray();

        $probe->closure(null, static fn() => 1);
        $probe->closure(null, static function (): void {});
        $probe->closure(null, fn() => 1);
        $probe->closure(null, 'strlen');
        $probe->closure(null);
    }

    public function more(Probe $probe): void
    {
        $callable = [$probe, 'count'];
        $probe->missing();
    }
}

final class ArrayShapeCalls
{
    /**
     * @param array{0?: 'a.b.c'} $optional
     * @param array{0: 'a.b.c'|'a.b'} $alternatives
     * @param array{0?: 'x', 1: 'a.b.c'} $requiredBesideOptional
     * @param array{0: 'a.b.c'|'x.y.z'} $deepAlternatives
     * @param array{0: 'a.b.c'|int} $stringOrInt
     */
    public function run(Probe $probe, $optional, $alternatives, $requiredBesideOptional, $deepAlternatives, $stringOrInt): void
    {
        $probe->contains(null, $optional);
        $probe->contains(null, $alternatives);
        $probe->contains(null, $requiredBesideOptional);
        $probe->contains(null, $deepAlternatives);
        $probe->contains(null, $stringOrInt);
    }
}
