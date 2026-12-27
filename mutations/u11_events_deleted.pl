my $old = <<'OLD';
        $DB->delete_records_select(
            'event',
OLD
chop $old;
my $new = <<'NEW';
        $DB->count_records_select(
            'event',
NEW
chop $new;
s/\Q$old\E/$new/ or die "U11 did not match";
