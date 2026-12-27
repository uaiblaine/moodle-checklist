my $old = <<'OLD';
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $table = new xmldb_table('checklist_comment_student');
OLD
chop $old;
my $new = <<'NEW';
        $dbman->add_index($table, $index);

        $table = new xmldb_table('checklist_comment_student');
NEW
chop $new;
s/\Q$old\E/$new/ or die "U14 did not match";
