my $old = <<'OLD';
            $dbman->add_index($table, $index);
        }

        $table = new xmldb_table('checklist_comment_student');
OLD
chop $old;
my $new = <<'NEW';
        }

        $table = new xmldb_table('checklist_comment_student');
NEW
chop $new;
s/\Q$old\E/$new/ or die "U13 did not match";
