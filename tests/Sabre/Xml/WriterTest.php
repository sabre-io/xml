<?php

declare(strict_types=1);

namespace Sabre\Xml;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;

class WriterTest extends TestCase
{
    protected Writer $writer;

    public function setUp(): void
    {
        $this->writer = new Writer();
        $this->writer->namespaceMap = [
            'http://sabredav.org/ns' => 's',
        ];
        $this->writer->openMemory();
        $this->writer->setIndent(true);
        $this->writer->startDocument();
    }

    /**
     * @param array<string, mixed> $input
     */
    public function compare(array $input, string $output): void
    {
        $this->writer->write($input);
        self::assertEquals($output, $this->writer->outputMemory());
    }

    public function testSimple(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => 'text',
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">text</s:root>

HI
        );
    }

    #[Depends('testSimple')]
    public function testSimpleQuotes(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => '"text"',
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">&quot;text&quot;</s:root>

HI
        );
    }

    public function testSimpleAttributes(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                'value' => 'text',
                'attributes' => [
                    'attr1' => 'attribute value',
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns" attr1="attribute value">text</s:root>

HI
        );
    }

    public function testMixedSyntax(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                '{http://sabredav.org/ns}single' => 'value',
                '{http://sabredav.org/ns}multiple' => [
                    [
                        'name' => '{http://sabredav.org/ns}foo',
                        'value' => 'bar',
                    ],
                    [
                        'name' => '{http://sabredav.org/ns}foo',
                        'value' => 'foobar',
                    ],
                ],
                [
                    'name' => '{http://sabredav.org/ns}attributes',
                    'value' => null,
                    'attributes' => [
                        'foo' => 'bar',
                    ],
                ],
                [
                    'name' => '{http://sabredav.org/ns}verbose',
                    'value' => 'syntax',
                    'attributes' => [
                        'foo' => 'bar',
                    ],
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:single>value</s:single>
 <s:multiple>
  <s:foo>bar</s:foo>
  <s:foo>foobar</s:foo>
 </s:multiple>
 <s:attributes foo="bar"/>
 <s:verbose foo="bar">syntax</s:verbose>
</s:root>

HI
        );
    }

    public function testNull(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => null,
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns"/>

HI
        );
    }

    public function testArrayFormat2(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                [
                    'name' => '{http://sabredav.org/ns}elem1',
                    'value' => 'text',
                    'attributes' => [
                        'attr1' => 'attribute value',
                    ],
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:elem1 attr1="attribute value">text</s:elem1>
</s:root>

HI
        );
    }

    public function testArrayOfValues(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                [
                    'name' => '{http://sabredav.org/ns}elem1',
                    'value' => [
                        'foo',
                        'bar',
                        'baz',
                    ],
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:elem1>foobarbaz</s:elem1>
</s:root>

HI
        );
    }

    #[Depends('testArrayFormat2')]
    public function testArrayFormat2NoValue(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                [
                    'name' => '{http://sabredav.org/ns}elem1',
                    'attributes' => [
                        'attr1' => 'attribute value',
                    ],
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:elem1 attr1="attribute value"/>
</s:root>

HI
        );
    }

    public function testCustomNamespace(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                '{urn:foo}elem1' => 'bar',
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <x1:elem1 xmlns:x1="urn:foo">bar</x1:elem1>
</s:root>

HI
        );
    }

    public function testGeneratedPrefixIsNotInNamespaceMap(): void
    {
        $this->writer->namespaceMap = [
            'http://sabredav.org/ns' => 'x1',
            'http://sabredav.org/ns2' => 'x3',
        ];
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                '{urn:foo}elem1' => [
                    '{http://sabredav.org/ns}elem2' => null,
                ],
                '{urn:bar}elem3' => null,
                '{urn:baz}elem4' => null,
            ],
        ], <<<HI
<?xml version="1.0"?>
<x1:root xmlns:x1="http://sabredav.org/ns" xmlns:x3="http://sabredav.org/ns2">
 <x2:elem1 xmlns:x2="urn:foo">
  <x1:elem2/>
 </x2:elem1>
 <x4:elem3 xmlns:x4="urn:bar"/>
 <x5:elem4 xmlns:x5="urn:baz"/>
</x1:root>

HI
        );
    }

    public function testEmptyNamespace(): void
    {
        // Empty namespaces are allowed, so we should support this.
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                '{}elem1' => 'bar',
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <elem1 xmlns="">bar</elem1>
</s:root>

HI
        );
    }

    public function testAttributes(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                [
                    'name' => '{http://sabredav.org/ns}elem1',
                    'value' => 'text',
                    'attributes' => [
                        'attr1' => 'val1',
                        '{http://sabredav.org/ns}attr2' => 'val2',
                        '{urn:foo}attr3' => 'val3',
                    ],
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:elem1 attr1="val1" s:attr2="val2" x1:attr3="val3" xmlns:x1="urn:foo">text</s:elem1>
</s:root>

HI
        );
    }

    public function testBaseElement(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => new Element\Base('hello'),
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">hello</s:root>

HI
        );
    }

    public function testElementObj(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => new Element\Mock(),
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:elem1>hiiii!</s:elem1>
</s:root>

HI
        );
    }

    public function testEmptyNamespacePrefix(): void
    {
        $this->writer->namespaceMap['http://sabredav.org/ns'] = null;
        $this->compare([
            '{http://sabredav.org/ns}root' => new Element\Mock(),
        ], <<<HI
<?xml version="1.0"?>
<root xmlns="http://sabredav.org/ns">
 <elem1>hiiii!</elem1>
</root>

HI
        );
    }

    public function testEmptyNamespacePrefixEmptyString(): void
    {
        $this->writer->namespaceMap['http://sabredav.org/ns'] = '';
        $this->compare([
            '{http://sabredav.org/ns}root' => new Element\Mock(),
        ], <<<HI
<?xml version="1.0"?>
<root xmlns="http://sabredav.org/ns">
 <elem1>hiiii!</elem1>
</root>

HI
        );
    }

    public function testDefaultNamespaceInsideEmptyNamespace(): void
    {
        $this->writer->namespaceMap['http://sabredav.org/ns'] = null;
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                '{http://sabredav.org/ns}elem1' => null,
                '{}elem2' => [
                    '{http://sabredav.org/ns}elem3' => null,
                ],
            ],
        ], <<<HI
<?xml version="1.0"?>
<root xmlns="http://sabredav.org/ns">
 <elem1/>
 <elem2 xmlns="">
  <elem3 xmlns="http://sabredav.org/ns"/>
 </elem2>
</root>

HI
        );
    }

    public function testRootInEmptyNamespaceWithDefaultNamespace(): void
    {
        $this->writer->namespaceMap['http://sabredav.org/ns'] = null;
        $this->compare([
            '{}root' => [
                '{http://sabredav.org/ns}elem1' => null,
            ],
        ], <<<HI
<?xml version="1.0"?>
<root xmlns="">
 <elem1 xmlns="http://sabredav.org/ns"/>
</root>

HI
        );
    }

    public function testWriteElement(): void
    {
        $this->writer->writeElement('{http://sabredav.org/ns}foo', 'content');

        $output = <<<HI
<?xml version="1.0"?>
<s:foo xmlns:s="http://sabredav.org/ns">content</s:foo>

HI;

        self::assertEquals($output, $this->writer->outputMemory());
    }

    public function testWriteElementComplex(): void
    {
        $this->writer->writeElement('{http://sabredav.org/ns}foo', new Element\KeyValue(['{http://sabredav.org/ns}bar' => 'test']));

        $output = <<<HI
<?xml version="1.0"?>
<s:foo xmlns:s="http://sabredav.org/ns">
 <s:bar>test</s:bar>
</s:foo>

HI;

        self::assertEquals($output, $this->writer->outputMemory());
    }

    public function testWriteBadObject(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->writer->write(new \stdClass());
    }

    public function testStartElementSimple(): void
    {
        $this->writer->startElement('foo');
        $this->writer->endElement();

        $output = <<<HI
<?xml version="1.0"?>
<foo xmlns:s="http://sabredav.org/ns"/>

HI;

        self::assertEquals($output, $this->writer->outputMemory());
    }

    public function testCallback(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => function (Writer $writer): void {
                $writer->text('deferred writer');
            },
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">deferred writer</s:root>

HI
        );
    }

    public function testResource(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->compare([
            '{http://sabredav.org/ns}root' => fopen('php://memory', 'r'),
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">deferred writer</s:root>

HI
        );
    }

    public function testClassMap(): void
    {
        $obj = (object) [
            'key1' => 'value1',
            'key2' => 'value2',
        ];

        $this->writer->classMap['stdClass'] = function (Writer $writer, $value): void {
            foreach (get_object_vars($value) as $key => $val) {
                $writer->writeElement('{http://sabredav.org/ns}'.$key, $val);
            }
        };

        $this->compare([
            '{http://sabredav.org/ns}root' => $obj,
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns">
 <s:key1>value1</s:key1>
 <s:key2>value2</s:key2>
</s:root>

HI
        );
    }

    public function testAttributeWithoutNamespace(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                'attributes' => ['{}attr' => 'value'],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns" attr="value"/>

HI
        );
    }

    public function testXmlNamespaceAttribute(): void
    {
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                'attributes' => ['{http://www.w3.org/XML/1998/namespace}lang' => 'en'],
            ],
        ], <<<HI
<?xml version="1.0"?>
<s:root xmlns:s="http://sabredav.org/ns" xml:lang="en"/>

HI
        );
    }

    #[DataProvider('emptyPrefixes')]
    public function testAttributeInDefaultNamespace(?string $prefix): void
    {
        $this->writer->namespaceMap['http://sabredav.org/ns'] = $prefix;
        $this->compare([
            '{http://sabredav.org/ns}root' => [
                'attributes' => ['{http://sabredav.org/ns}attr' => 'value'],
            ],
        ], <<<HI
<?xml version="1.0"?>
<root xmlns="http://sabredav.org/ns" x1:attr="value" xmlns:x1="http://sabredav.org/ns"/>

HI
        );
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function emptyPrefixes(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
        ];
    }
}
