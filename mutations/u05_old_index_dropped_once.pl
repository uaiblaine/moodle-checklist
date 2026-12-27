my $old = <<'OLD';
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

OLD
chop $old;
my $new = <<'NEW';
        $dbman->drop_index($table, $index);

NEW
chop $new;
s/\Q$old\E/$new/ or die "U05 did not match";
