my $old = <<'OLD';
        // The time of the last email
OLD
chop $old;
my $new = <<'NEW';
        $data->timenotified = $this->apply_date_offset($data->timenotified);
        // The time of the last email
NEW
chop $new;
s/\Q$old\E/$new/ or die "B21 did not match";
