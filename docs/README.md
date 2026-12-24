# Documentation

One page per area. Every page gives the signature of each method, what it returns and where it may surprise you.

| Page                                            | What is there                                                                |
|-------------------------------------------------|------------------------------------------------------------------------------|
| [Arrays](./arrays.md)                           | `Arr`: paths, selecting, reshaping, sorting                                  |
| [Strings](./strings.md)                         | `Str`: case, slugs, masking, identifiers; `URLify`: transliteration          |
| [Collections](./collections.md)                 | `ArrayCollection`, `HashCollection`                                          |
| [Storage](./storage.md)                         | `Storage`, nested data behind a path                                         |
| [JSON](./json.md)                               | `Json`; how objects are converted; the interfaces `Arrayable` and `Jsonable` |
| [Numbers, bits and Base64](./numbers.md)        | `Number`, `Bit`, `B64`                                                       |
| [Enums](./enums.md)                             | `WithEnhances`, `WithEnhancesForStrings`                                     |
| [PostgreSQL](./postgresql.md)                   | array and point literals, `Point`, `GeoPoint`                                |
| [Conditional handler](./conditional-handler.md) | `ConditionalHandler`, a piece of work with its condition                     |
| [Traits](./traits.md)                           | fourteen traits for classes of your own                                      |
| [Exceptions](./exceptions.md)                   | the exceptions and the interface they share                                  |
| [Functions](./functions.md)                     | `Func` and the global functions                                              |
| [Testing helpers](./testing.md)                 | two traits for PHPUnit tests                                                 |

To move to a new version see the [upgrade guide](../UPGRADE.md).

A comment after a call in the examples is its result. `e.g.` marks a result that is different every time.

## Index of methods

### Arr

[accessible](./arrays.md#exists-accessible),
[collapse](./arrays.md#flatten-collapse),
[crossJoin](./arrays.md#divide-crossjoin-fillkeysbyvalues),
[dataToArray](./arrays.md#toarray-datatoarray),
[divide](./arrays.md#divide-crossjoin-fillkeysbyvalues),
[dot](./arrays.md#dot-undot),
[duplicates](./arrays.md#duplicates),
[except](./arrays.md#only-except),
[exists](./arrays.md#exists-accessible),
[fillKeysByValues](./arrays.md#divide-crossjoin-fillkeysbyvalues),
[first](./arrays.md#first-last),
[flatten](./arrays.md#flatten-collapse),
[fromPostgresArray](./postgresql.md#arrfrompostgresarray),
[fromPostgresArrayWithBraces](./postgresql.md#arrfrompostgresarraywithbraces),
[fromPostgresPoint](./postgresql.md#arrtopostgrespoint-arrfrompostgrespoint),
[get](./arrays.md#get),
[has](./arrays.md#has),
[isAssoc](./arrays.md#islist-isassoc),
[isList](./arrays.md#islist-isassoc),
[keyBy](./arrays.md#keyby),
[last](./arrays.md#first-last),
[map](./arrays.md#map),
[merge](./arrays.md#merge),
[only](./arrays.md#only-except),
[pluck](./arrays.md#pluck),
[prepend](./arrays.md#prepend-wrap),
[random](./arrays.md#random),
[remove](./arrays.md#remove),
[removeByValue](./arrays.md#removebyvalue),
[replaceByTemplate](./arrays.md#replacebytemplate),
[set](./arrays.md#set),
[shuffle](./arrays.md#sortrecursive-shuffle),
[sortRecursive](./arrays.md#sortrecursive-shuffle),
[toArray](./arrays.md#toarray-datatoarray),
[toIndexedArray](./arrays.md#toindexedarray),
[toPostgresArray](./postgresql.md#arrtopostgresarray),
[toPostgresPoint](./postgresql.md#arrtopostgrespoint-arrfrompostgrespoint),
[undot](./arrays.md#dot-undot),
[where](./arrays.md#where-wherenotnull),
[whereNotNull](./arrays.md#where-wherenotnull),
[wrap](./arrays.md#prepend-wrap)

### Str

[after](./strings.md#before-after-between),
[before](./strings.md#before-after-between),
[between](./strings.md#before-after-between),
[clearCache](./strings.md#clearcache),
[contains](./strings.md#contains-startswith-endswith),
[endsWith](./strings.md#contains-startswith-endswith),
[isRegExp](./strings.md#isregexp),
[lcFirst](./strings.md#title-ucfirst-lcfirst),
[limit](./strings.md#truncate-limit),
[mask](./strings.md#mask-replacestrto),
[padBoth](./strings.md#padleft-padright-padboth),
[padLeft](./strings.md#padleft-padright-padboth),
[padRight](./strings.md#padleft-padright-padboth),
[random](./strings.md#random-uuid-ulid),
[removeAccents](./strings.md#removeaccents),
[removeMultiSpace](./strings.md#squish-removemultispace),
[replaceByTemplate](./strings.md#replacebytemplate),
[replaceStrTo](./strings.md#mask-replacestrto),
[slugify](./strings.md#slugify),
[slugifyWithFormat](./strings.md#slugifywithformat),
[squish](./strings.md#squish-removemultispace),
[startsWith](./strings.md#contains-startswith-endswith),
[title](./strings.md#title-ucfirst-lcfirst),
[toCamel](./strings.md#tocamel-tolowercamel-tocamelinitcase),
[toCamelInitCase](./strings.md#tocamel-tolowercamel-tocamelinitcase),
[toDelimited](./strings.md#todelimited-toscreamingdelimited),
[toKebab](./strings.md#tosnake-tokebab-toscreamingsnake),
[toLowerCamel](./strings.md#tocamel-tolowercamel-tocamelinitcase),
[toScreamingDelimited](./strings.md#todelimited-toscreamingdelimited),
[toScreamingSnake](./strings.md#tosnake-tokebab-toscreamingsnake),
[toSnake](./strings.md#tosnake-tokebab-toscreamingsnake),
[trimPrefix](./strings.md#trimprefix-trimsuffix),
[trimSuffix](./strings.md#trimprefix-trimsuffix),
[truncate](./strings.md#truncate-limit),
[ucFirst](./strings.md#title-ucfirst-lcfirst),
[ulid](./strings.md#random-uuid-ulid),
[uuid](./strings.md#random-uuid-ulid),
[wrap](./strings.md#wrap)

### URLify

[downcode](./strings.md#transliteration),
[seemsUTF8](./strings.md#transliteration)

### ArrayCollection

[add](./collections.md#add-push-prepend-set),
[all](./collections.md#all-toarray-tojson),
[avg](./collections.md#sum-avg-median-min-max),
[chunk](./collections.md#flatten-collapse-chunk),
[clear](./collections.md#remove-removeelement-clear),
[clone](./collections.md#creating),
[collapse](./collections.md#flatten-collapse-chunk),
[concat](./collections.md#merge-concat),
[contains](./collections.md#get-containskey-contains-indexof),
[containsKey](./collections.md#get-containskey-contains-indexof),
[count](./collections.md#count-isempty),
[countBy](./collections.md#countby),
[current](./collections.md#key-current-next),
[diff](./collections.md#diff-intersect),
[each](./collections.md#each-tap-pipe),
[every](./collections.md#every-some),
[exists](./collections.md#exists-findfirst-partition-testforall),
[filter](./collections.md#filter-reject),
[findFirst](./collections.md#exists-findfirst-partition-testforall),
[first](./collections.md#first-last),
[flatten](./collections.md#flatten-collapse-chunk),
[flip](./collections.md#flip-zip),
[get](./collections.md#get-containskey-contains-indexof),
[getKeys](./collections.md#values-getvalues-getkeys),
[getValues](./collections.md#values-getvalues-getkeys),
[groupBy](./collections.md#groupby),
[implode](./collections.md#implode),
[indexOf](./collections.md#get-containskey-contains-indexof),
[intersect](./collections.md#diff-intersect),
[isEmpty](./collections.md#count-isempty),
[key](./collections.md#key-current-next),
[keyBy](./collections.md#keyby-mapbykey),
[last](./collections.md#first-last),
[lazy](./collections.md#lazy),
[map](./collections.md#map-mapinto),
[mapByKey](./collections.md#keyby-mapbykey),
[mapInto](./collections.md#map-mapinto),
[max](./collections.md#sum-avg-median-min-max),
[median](./collections.md#sum-avg-median-min-max),
[merge](./collections.md#merge-concat),
[min](./collections.md#sum-avg-median-min-max),
[next](./collections.md#key-current-next),
[partition](./collections.md#exists-findfirst-partition-testforall),
[pipe](./collections.md#each-tap-pipe),
[pluck](./collections.md#pluck),
[prepend](./collections.md#add-push-prepend-set),
[push](./collections.md#add-push-prepend-set),
[random](./collections.md#random),
[reduce](./collections.md#reduce),
[reject](./collections.md#filter-reject),
[remove](./collections.md#remove-removeelement-clear),
[removeElement](./collections.md#remove-removeelement-clear),
[reverse](./collections.md#sort-sortdesc-sortkeys-reverse),
[set](./collections.md#add-push-prepend-set),
[skip](./collections.md#take-skip-slice),
[slice](./collections.md#take-skip-slice),
[some](./collections.md#every-some),
[sort](./collections.md#sort-sortdesc-sortkeys-reverse),
[sortBy](./collections.md#sortby),
[sortDesc](./collections.md#sort-sortdesc-sortkeys-reverse),
[sortKeys](./collections.md#sort-sortdesc-sortkeys-reverse),
[sum](./collections.md#sum-avg-median-min-max),
[take](./collections.md#take-skip-slice),
[tap](./collections.md#each-tap-pipe),
[testForAll](./collections.md#exists-findfirst-partition-testforall),
[toArray](./collections.md#all-toarray-tojson),
[toJson](./collections.md#all-toarray-tojson),
[transform](./collections.md#transform),
[unique](./collections.md#unique),
[unless](./collections.md#when-unless),
[values](./collections.md#values-getvalues-getkeys),
[when](./collections.md#when-unless),
[whereInstanceOf](./collections.md#whereinstanceof),
[zip](./collections.md#flip-zip)

### HashCollection

[add](./collections.md#reading-and-writing),
[all](./collections.md#reading-and-writing),
[clear](./collections.md#reading-and-writing),
[contains](./collections.md#reading-and-writing),
[count](./collections.md#reading-and-writing),
[each](./collections.md#working-with-the-elements),
[filter](./collections.md#working-with-the-elements),
[find](./collections.md#working-with-the-elements),
[get](./collections.md#reading-and-writing),
[groupBy](./collections.md#working-with-the-elements),
[hasKey](./collections.md#reading-and-writing),
[implode](./collections.md#working-with-the-elements),
[isEmpty](./collections.md#reading-and-writing),
[keys](./collections.md#reading-and-writing),
[map](./collections.md#working-with-the-elements),
[partition](./collections.md#working-with-the-elements),
[reduce](./collections.md#working-with-the-elements),
[remove](./collections.md#reading-and-writing),
[set](./collections.md#reading-and-writing),
[sortBy](./collections.md#working-with-the-elements),
[toArray](./collections.md#reading-and-writing),
[values](./collections.md#reading-and-writing)

### Storage

[all](./storage.md#all-toarray),
[clear](./storage.md#count-countrecursive-isempty-clear),
[count](./storage.md#count-countrecursive-isempty-clear),
[countRecursive](./storage.md#count-countrecursive-isempty-clear),
[except](./storage.md#only-except),
[exist](./storage.md#get-exist),
[get](./storage.md#get-exist),
[isEmpty](./storage.md#count-countrecursive-isempty-clear),
[merge](./storage.md#merge),
[only](./storage.md#only-except),
[remove](./storage.md#set-remove),
[set](./storage.md#set-remove),
[toArray](./storage.md#all-toarray)

### Json

[decode](./json.md#decode-decodeorthrow),
[decodeOrThrow](./json.md#decode-decodeorthrow),
[encode](./json.md#encode-encodeorthrow),
[encodeOrThrow](./json.md#encode-encodeorthrow),
[htmlEncode](./json.md#prettyprint-htmlencode),
[isValid](./json.md#isvalid),
[prettyPrint](./json.md#prettyprint-htmlencode)

### Number

[clamp](./numbers.md#clamp),
[format](./numbers.md#format),
[humanize](./numbers.md#humanize),
[isInteger](./numbers.md#isinteger),
[ordinal](./numbers.md#ordinal),
[percentage](./numbers.md#percentage),
[safeInt](./numbers.md#safeint)

### Bit

[addFlag](./numbers.md#grant-addflag-removeflag-toggleflag),
[checkFlag](./numbers.md#checkflag-hasall-hasany-hasflagin),
[decBinPad](./numbers.md#decbinpad),
[flags](./numbers.md#flags),
[grant](./numbers.md#grant-addflag-removeflag-toggleflag),
[hasAll](./numbers.md#checkflag-hasall-hasany-hasflagin),
[hasAny](./numbers.md#checkflag-hasall-hasany-hasflagin),
[hasFlagIn](./numbers.md#checkflag-hasall-hasany-hasflagin),
[removeFlag](./numbers.md#grant-addflag-removeflag-toggleflag),
[toggleFlag](./numbers.md#grant-addflag-removeflag-toggleflag)

### B64

[decode](./numbers.md#encode-decode-decodeorthrow),
[decodeOrThrow](./numbers.md#encode-decode-decodeorthrow),
[decodeSafe](./numbers.md#encodesafe-decodesafe),
[encode](./numbers.md#encode-decode-decodeorthrow),
[encodeSafe](./numbers.md#encodesafe-decodesafe)

### Enum traits

[casesToEscapeString](./enums.md#casestostring-casestoescapestring),
[casesToString](./enums.md#casestostring-casestoescapestring),
[fromName](./enums.md#tryfromname-fromname),
[hasName](./enums.md#hasname-hasvalue),
[hasValue](./enums.md#hasname-hasvalue),
[labels](./enums.md#labels-tovaluekeyarray-tokeyvaluearray),
[names](./enums.md#names-values),
[random](./enums.md#random),
[toKeyValueArray](./enums.md#labels-tovaluekeyarray-tokeyvaluearray),
[toValueKeyArray](./enums.md#labels-tovaluekeyarray-tokeyvaluearray),
[tryFromName](./enums.md#tryfromname-fromname),
[values](./enums.md#names-values)

### Point and GeoPoint

[calcDistance](./postgresql.md#point-geopoint),
[castFromDatabase](./postgresql.md#point-geopoint),
[fromArray](./postgresql.md#point-geopoint),
[fromJson](./postgresql.md#point-geopoint),
[toArray](./postgresql.md#point-geopoint),
[toJson](./postgresql.md#point-geopoint),
[toPgDB](./postgresql.md#point-geopoint)

### ConditionalHandler

[handleIf](./conditional-handler.md#methods),
[make](./conditional-handler.md#methods),
[resolve](./conditional-handler.md#methods)

### Func

[attributeToGetterMethod](./functions.md#findgettermethod-findsettermethod),
[attributeToSetterMethod](./functions.md#findgettermethod-findsettermethod),
[classBasename](./functions.md#classbasename-classnamespace),
[classNamespace](./functions.md#classbasename-classnamespace),
[classUsesRecursive](./functions.md#classusesrecursive-traitusesrecursive-doestraituse),
[dataGet](./functions.md#dataget),
[doesTraitUse](./functions.md#classusesrecursive-traitusesrecursive-doestraituse),
[eachValue](./functions.md#mapvalue-eachvalue),
[findGetterMethod](./functions.md#findgettermethod-findsettermethod),
[findSetterMethod](./functions.md#findgettermethod-findsettermethod),
[getPropertyValue](./functions.md#publicpropertyexists-getpropertyvalue),
[instance](./functions.md#instance),
[isTrue](./functions.md#istrue),
[mapValue](./functions.md#mapvalue-eachvalue),
[publicPropertyExists](./functions.md#publicpropertyexists-getpropertyvalue),
[remoteCall](./functions.md#remotecall-remotestaticcall-remotestaticcallorthrow),
[remoteStaticCall](./functions.md#remotecall-remotestaticcall-remotestaticcallorthrow),
[remoteStaticCallOrThrow](./functions.md#remotecall-remotestaticcall-remotestaticcallorthrow),
[traitUsesRecursive](./functions.md#classusesrecursive-traitusesrecursive-doestraituse),
[value](./functions.md#value),
[when](./functions.md#when)

### Traits

- [Maker](./traits.md#maker): make
- [Singleton](./traits.md#singleton): getInstance
- [Whener](./traits.md#whener): when
- [Thrower](./traits.md#thrower): throw, throwIf, throwIfReturn
- [UseErrorsBox](./traits.md#useerrorsbox): addError, clearErrors, error, errors, errorsCount, firstError, hasErrors
- [Metable](./traits.md#metable): meta, metaAttribute, setMetaAttribute, withMeta
- [HasPrePostActions](./traits.md#hasprepostactions): addCallbackAction, getCallbackActions, runActions
- [UseStorage](./traits.md#usestorage): get, propExists, set
- [ConfigurableTrait](./traits.md#configurabletrait): configurable
- [ReadOnlyProperties](./traits.md#readonlyproperties): readOnlyProperties
- [ConsolePrint](./traits.md#consoleprint): print, printError
- [TraitBooter](./traits.md#traitbooter): boot, booted, bootIfNotBooted, booting, bootTraits, clearBooted
- [TraitInitializer](./traits.md#traitinitializer): initializeTraits
- [AdditionalAssertionsTrait](./testing.md#additionalassertionstrait): assertClassUsesTraits
- [TestingHelper](./testing.md#testinghelper): getProperty, runProtectedMethod
