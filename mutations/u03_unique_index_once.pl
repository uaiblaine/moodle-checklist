my $old = <<'OLD';
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // The new index
OLD
chop $old;
my $new = <<'NEW';
        $dbman->add_index($table, $index);

        // The new index
NEW
chop $new;
s/\Q$old\E/$new/ or die "U03 did not match";
