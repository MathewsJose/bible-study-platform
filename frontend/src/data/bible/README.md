# Bundled Bible text

The frontend ships Bible chapters as lazy-loaded, per-book JSON chunks. `drb` contains the public-domain Douay-Rheims Challoner Revision (1899 edition); `cpdv` contains the public-domain Catholic Public Domain Version. The text data was sourced from the [Scrollmapper Bible Databases](https://github.com/scrollmapper/bible_databases) project. The CPDV is also declared public domain by its [publisher](https://sacredbible.org/catholic/version.htm).

Only the 73 books listed by the app are included. The reader loads one book chunk for the selected translation and chapter. Bible text does not use the backend `/bible` endpoint. NRSV-CE is not included because this project does not have a licensed local copy.
