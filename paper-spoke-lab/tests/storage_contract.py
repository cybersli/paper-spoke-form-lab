import re, sqlite3, unittest
from pathlib import Path
class Storage(unittest.TestCase):
    def test_primary_key_and_replays(self):
        source=(Path(__file__).resolve().parents[1]/'paper-spoke-lab.php').read_text()
        self.assertIn('PRIMARY KEY  (submission_id)',source)
        ddl=re.search(r'CREATE TABLE \{\$table\} \((.*?)\) \{\$charset\};',source,re.S).group(1)
        sql=re.search(r'INSERT INTO \{\$table\} \(submission_id, service\) VALUES \(%s, %s\)',source).group(0).replace('{$table}','lab').replace('%s','?')
        db=sqlite3.connect(':memory:'); db.execute('CREATE TABLE lab ('+ddl+')'); db.execute(sql,('id-a','wheel'))
        for value in ('wheel','brakes'):
            with self.assertRaises(sqlite3.IntegrityError): db.execute(sql,('id-a',value))
        db.execute(sql,('id-b','wheel')); self.assertEqual(db.execute('SELECT * FROM lab ORDER BY submission_id').fetchall(),[('id-a','wheel'),('id-b','wheel')])
if __name__=='__main__': unittest.main()
